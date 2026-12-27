<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOrderCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Category $category;

    private Template $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Verifikator',
            'email' => 'admin-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customer = User::create([
            'name' => 'Nina Customer',
            'email' => 'nina-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'phone' => '6281234567890',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);

        $this->template = Template::create([
            'category_id' => $this->category->id,
            'name' => 'KhitanClassic',
            'slug' => 'khitan-classic-'.uniqid(),
            'folder_path' => 'khitan-classic',
            'price' => '149000',
            'settings_schema' => [
                ['group' => 'anak', 'label' => 'Data Anak', 'fields' => [
                    ['key' => 'child.name', 'label' => 'Nama Anak', 'type' => 'text'],
                    ['key' => 'event.address', 'label' => 'Alamat', 'type' => 'text'],
                    ['key' => 'amplop.account', 'label' => 'No. Rekening', 'type' => 'text'],
                ]],
            ],
        ]);
    }

    private function makeOrder(string $status = 'waiting_verification', string $mode = 'self_service', bool $withInvitation = true): Order
    {
        $order = Order::create([
            'order_code' => 'ORD-'.strtoupper(substr(md5(uniqid()), 0, 8)),
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'setup_mode' => $mode,
            'status' => $status,
            'amount' => '119000.00',
            'assisted_fee' => $mode === 'assisted' ? '50000.00' : '0.00',
        ]);

        if ($withInvitation) {
            Invitation::create([
                'user_id' => $this->customer->id,
                'template_id' => $this->template->id,
                'order_id' => $order->id,
                'slug' => 'undangan-'.substr(md5(uniqid()), 0, 8),
                'title' => 'Undangan Addar',
                'child_name' => 'Addar',
                'status' => 'draft',
            ]);
        }

        return $order;
    }

    public function test_verifikasi_order_mengaktifkan_undangan_tanpa_publish(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->admin)
            ->post('/admin/order/'.$order->id.'/verifikasi')
            ->assertRedirect();

        $order->refresh();

        $this->assertSame('active', $order->status);
        $this->assertSame($this->admin->id, $order->verified_by);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->verified_at);

        $order->invitation->refresh();
        $this->assertSame('draft', $order->invitation->status);
    }

    public function test_verifikasi_order_assisted_langsung_masuk_review(): void
    {
        $order = $this->makeOrder(mode: 'assisted');

        $this->actingAs($this->admin)->post('/admin/order/'.$order->id.'/verifikasi')->assertRedirect();

        $order->refresh();
        $this->assertSame('review', $order->status);
        $this->assertSame('todo', $order->work_status);
    }

    public function test_tolak_order_wajib_isi_alasan(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->admin)
            ->post('/admin/order/'.$order->id.'/tolak', ['admin_note' => ''])
            ->assertSessionHasErrors('admin_note');

        $order->refresh();
        $this->assertSame('waiting_verification', $order->status);
    }

    public function test_tolak_order_mencatat_alasan_admin(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->admin)
            ->post('/admin/order/'.$order->id.'/tolak', [
                'admin_note' => 'Bukti transfer tidak jelas, mohon unggah ulang.',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('Bukti transfer tidak jelas, mohon unggah ulang.', $order->admin_note);
        $this->assertSame($this->admin->id, $order->verified_by);
    }

    public function test_alur_pengerjaan_assisted_hingga_minta_review(): void
    {
        $order = $this->makeOrder(status: 'review', mode: 'assisted');
        $order->update(['work_status' => 'in_progress', 'paid_at' => now(), 'verified_by' => $this->admin->id, 'verified_at' => now()]);

        $this->actingAs($this->admin)->get('/admin/pengerjaan')->assertOk();
        $this->actingAs($this->admin)->get('/admin/pengerjaan/'.$order->id)->assertOk();

        $this->actingAs($this->admin)->post('/admin/pengerjaan/'.$order->id.'/selesai')->assertRedirect();

        $order->refresh();
        $this->assertSame('done', $order->work_status);
        $this->assertSame('review', $order->status);
    }

    public function test_selesai_ditolak_bila_belum_mulai(): void
    {
        $order = $this->makeOrder(status: 'review', mode: 'assisted');
        $order->update(['paid_at' => now(), 'verified_by' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->post('/admin/pengerjaan/'.$order->id.'/selesai')
            ->assertSessionHasErrors();

        $order->refresh();
        $this->assertSame('todo', $order->work_status);
    }

    public function test_force_publish_undangan_menuntaskan_pengerjaan_assisted(): void
    {
        $order = $this->makeOrder(status: 'review', mode: 'assisted');
        $order->update(['paid_at' => now(), 'verified_by' => $this->admin->id, 'work_status' => 'in_progress']);

        $invitation = $order->invitation;

        $this->actingAs($this->admin)
            ->post('/admin/undangan/'.$invitation->slug.'/publish')
            ->assertRedirect();

        $invitation->refresh();
        $order->refresh();

        $this->assertSame('published', $invitation->status);
        $this->assertNotNull($invitation->expires_at);
        $this->assertSame('active', $order->status);
        $this->assertSame('done', $order->work_status);
    }

    public function test_editor_admin_menyetel_kolom_dan_data_json(): void
    {
        $order = $this->makeOrder();
        $invitation = $order->invitation;
        $invitation->update(['data' => ['amplop' => ['bank' => 'BCA']]]);

        $this->actingAs($this->admin)
            ->put('/admin/undangan/'.$invitation->slug.'/data', [
                'fields' => [
                    'child.name' => 'Addar Quthni',
                    'event.address' => 'Kediaman Keluarga',
                    'amplop.account' => '8420708964',
                ],
                'features' => ['countdown' => '1', 'music' => '0'],
                'agenda' => [['time' => '07.00', 'title' => 'Prosesi'], ['time' => '', 'title' => '']],
            ])
            ->assertRedirect();

        $invitation->refresh();

        $this->assertSame('Addar Quthni', $invitation->child_name);
        $this->assertSame('Kediaman Keluarga', $invitation->address);
        $this->assertSame('8420708964', $invitation->data['amplop']['account']);
        $this->assertSame('BCA', $invitation->data['amplop']['bank']);
        $this->assertTrue($invitation->features['countdown']);
        $this->assertFalse($invitation->features['music']);
        $this->assertCount(1, $invitation->agenda);
    }

    public function test_set_kadaluarsa_undangan(): void
    {
        $order = $this->makeOrder();
        $invitation = $order->invitation;

        $this->actingAs($this->admin)
            ->post('/admin/undangan/'.$invitation->slug.'/kadaluarsa', ['expires_at' => now()->addDays(7)->format('Y-m-d H:i:s')])
            ->assertRedirect();

        $invitation->refresh();
        $this->assertNotNull($invitation->expires_at);
    }

    public function test_blokir_dan_buka_akun_customer(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/customer/'.$this->customer->id.'/toggle')
            ->assertRedirect();

        $this->customer->refresh();
        $this->assertFalse($this->customer->is_active);

        $this->actingAs($this->admin)
            ->post('/admin/customer/'.$this->customer->id.'/toggle')
            ->assertRedirect();

        $this->customer->refresh();
        $this->assertTrue($this->customer->is_active);
    }

    public function test_admin_tidak_bisa_diblokir(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/customer/'.$this->admin->id.'/toggle')
            ->assertSessionHasErrors();

        $this->admin->refresh();
        $this->assertTrue($this->admin->is_active);
    }

    public function test_simpan_grup_pengaturan_dan_flush_cache(): void
    {
        // Panaskan cache dengan nilai lama.
        Setting::create(['key' => 'payment.account', 'value' => '111', 'type' => 'string']);
        $this->assertSame('111', SettingService::get('payment.account'));

        $this->actingAs($this->admin)
            ->put('/admin/pengaturan', [
                'group' => 'pembayaran',
                'values' => [
                    'payment.bank_name' => 'Bank Mandiri',
                    'payment.account' => '999888777',
                    'payment.holder' => 'HNET Solution',
                    'payment.instruction' => 'Cek nominal dengan teliti.',
                    'payment.expire_hours' => '24',
                ],
            ])
            ->assertRedirect();

        // Nilai lama ter-cache harusnya sudah diganti (cache ter-flush saat simpan).
        $this->assertSame('999888777', SettingService::get('payment.account'));
    }

    public function test_index_customer_menampilkan_ringkasan(): void
    {
        $this->makeOrder(status: 'review');
        $this->makeOrder('active', 'self_service', false);

        $response = $this->actingAs($this->admin)->get('/admin/customer');

        $response->assertOk();
        $response->assertSee($this->customer->name);
    }
}
