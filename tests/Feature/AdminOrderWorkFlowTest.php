<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * DoD Fase 6 (docs/09): alur uang end-to-end — order pending → bukti →
 * verifikasi (aktif) → tolak wajib catatan → expirasi otomatis → jalur
 * assisted lengkap (brief → kunci → mulai → selesai → review → publish)
 * → pengingat review `works:remind`.
 */
class AdminOrderWorkFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Template $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('password123'),
            'role' => 'admin', 'is_active' => true,
        ]);

        $this->customer = User::create([
            'name' => 'Customer Budi', 'email' => 'budi@example.test', 'password' => bcrypt('password123'),
            'phone' => '628123456789', 'role' => 'customer', 'is_active' => true,
        ]);

        $this->template = $this->makeTemplate();
        $this->seed(\Database\Seeders\SettingSeeder::class);
    }

    public function test_verifikasi_mengaktifkan_undangan_dan_penolakan_wajib_catatan(): void
    {
        Storage::fake('public');

        // Tolak hanya berlaku untuk order yang sudah mengunggah bukti
        // (waiting_verification) — docs/04 §5.
        $order = $this->makeOrder('waiting_verification');
        $this->makeInvitation($order);

        // Tolak tanpa alasan → ditolak validator.
        $this->actingAs($this->admin)
            ->post(route('admin.orders.reject', $order), ['admin_note' => ''])
            ->assertSessionHasErrors('admin_note');

        // Dengan alasan → cancelled + audit; customer melihat alasannya.
        $this->actingAs($this->admin)
            ->post(route('admin.orders.reject', $order), ['admin_note' => 'Bukti tidak jelas, nominal tidak cocok'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame($this->admin->id, $order->verified_by);
        $this->assertNotNull($order->verified_at);

        $this->actingAs($this->customer)
            ->get(route('customer.order.show', $order))
            ->assertOk()
            ->assertSee('Bukti tidak jelas, nominal tidak cocok');

        // Order kedua (self_service): diverifikasi → aktif + paid + tercatat adminnya.
        $order2 = $this->makeOrder('waiting_verification', null, 'self_service');
        $this->makeInvitation($order2, 'undangan-addar-uji02');

        $this->actingAs($this->admin)
            ->post(route('admin.orders.verify', $order2))
            ->assertRedirect();

        $order2->refresh();
        $this->assertSame('active', $order2->status);
        $this->assertNotNull($order2->paid_at);
        $this->assertSame($this->admin->id, $order2->verified_by);
    }

    public function test_kode_unik_berbeda_antar_order_menunggu_pembayaran(): void
    {
        $other = User::create([
            'name' => 'Customer Sari', 'email' => 'sari@example.test', 'password' => bcrypt('password123'),
            'phone' => '628987654321', 'role' => 'customer', 'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->post(route('customer.order.store', $this->template), ['setup_mode' => 'self_service', 'title' => 'Undangan Addar'])
            ->assertRedirect();

        $this->actingAs($other)
            ->post(route('customer.order.store', $this->template), ['setup_mode' => 'self_service', 'title' => 'Undangan Sari'])
            ->assertRedirect();

        [$first, $second] = Order::query()->orderBy('id')->get();

        $this->assertSame('pending', $first->status);
        $this->assertSame('pending', $second->status);
        $this->assertNotNull($first->unique_amount);
        $this->assertNotNull($second->unique_amount);
        $this->assertNotSame((float) $first->unique_amount, (float) $second->unique_amount);
    }

    public function test_order_pending_kadaluarsa_otomatis(): void
    {
        $lewat = $this->makeOrder('pending', now()->subDay());
        $masih = $this->makeOrder('pending', now()->addDay());
        $menungguVerifikasi = $this->makeOrder('waiting_verification', now()->subDay());

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('expired', $lewat->refresh()->status);
        $this->assertSame('pending', $masih->refresh()->status);
        // Sudah transfer & menunggu verifikasi admin — tidak ikut kadaluarsa.
        $this->assertSame('waiting_verification', $menungguVerifikasi->refresh()->status);
    }

    public function test_jalur_assisted_lengkap_dari_brief_sampai_publish(): void
    {
        Storage::fake('public');

        // 1. Order assisted + bukti → verifikasi admin.
        $this->actingAs($this->customer)
            ->post(route('customer.order.store', $this->template), ['setup_mode' => 'assisted', 'title' => 'Undangan Assisted'])
            ->assertRedirect();

        $order = Order::query()->where('user_id', $this->customer->id)->firstOrFail();

        $this->actingAs($this->customer)
            ->post(route('customer.order.proof', $order), [
                'proof' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)->post(route('admin.orders.verify', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame('review', $order->status);
        $this->assertSame('todo', $order->work_status);

        // 2. Brief diisi customer.
        $this->actingAs($this->customer)
            ->post(route('customer.order.brief.store', $order), [
                'child_name' => 'Addar Quthni Poldi',
                'style_notes' => 'Gaya santai ya, ada doa singkat.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('order_briefs', [
            'order_id' => $order->id,
            'child_name' => 'Addar Quthni Poldi',
        ]);

        // Halaman pengerjaan admin menampilkan brief customer.
        $this->actingAs($this->admin)
            ->get(route('admin.works.show', $order))
            ->assertOk()
            ->assertSee('Addar Quthni Poldi');

        // 3. Admin mulai → brief terkunci dari customer.
        $this->actingAs($this->admin)->post(route('admin.works.start', $order))->assertRedirect();
        $this->assertSame('in_progress', $order->refresh()->work_status);

        $this->actingAs($this->customer)
            ->post(route('customer.order.brief.store', $order), ['child_name' => 'Diubah'])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('order_briefs', ['order_id' => $order->id, 'child_name' => 'Addar Quthni Poldi']);

        // 4. Selesai & minta review → banner review muncul di /app.
        $this->actingAs($this->admin)->post(route('admin.works.complete', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame('done', $order->work_status);
        $this->assertSame('review', $order->status);

        $this->actingAs($this->customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Silakan review');

        // 5. Customer puas → publish sendiri → order selesai (active).
        $invitation = $order->invitation;
        $this->actingAs($this->customer)
            ->put(route('customer.invitation.update', $invitation), [
                'fields' => [
                    'child.name' => 'Addar Quthni Poldi',
                    'event.dateISO' => '2027-01-02T08:00',
                    'event.address' => 'Kediaman keluarga, Jl. Merdeka No. 1',
                    'event.mapsUrl' => 'https://maps.app.goo.gl/xyz',
                    'rsvp.waNumber' => '082213943355',
                    'sender.host' => 'Keluarga Nurhadi & Nina Gustiana',
                ],
                'features' => ['gallery' => '0', 'rsvp' => '1'],
            ])
            ->assertRedirect();

        $this->actingAs($this->customer)
            ->post(route('customer.invitation.publish', $invitation))
            ->assertRedirect(route('customer.invitation.publish.show', $invitation));

        $invitation->refresh();
        $this->assertSame('published', $invitation->status);
        $this->assertSame('active', $order->refresh()->status);
    }

    public function test_works_remind_menandai_order_menunggu_review(): void
    {
        $lama = $this->makeOrder('review');
        $lama->forceFill(['work_status' => 'done', 'paid_at' => now()->subDays(2)])->save();
        $this->makeInvitation($lama, 'undangan-remind-01');

        $baru = $this->makeOrder('review');
        $baru->forceFill(['work_status' => 'done', 'paid_at' => now()->subHour()])->save();
        $this->makeInvitation($baru, 'undangan-remind-02');

        $sudahTayang = $this->makeOrder('review');
        $sudahTayang->forceFill(['work_status' => 'done', 'paid_at' => now()->subDays(3)])->save();
        $this->makeInvitation($sudahTayang, 'undangan-remind-03', 'published');

        $this->artisan('works:remind')->assertSuccessful();

        $this->assertNotNull($lama->refresh()->review_reminded_at);
        $this->assertNull($baru->refresh()->review_reminded_at);
        $this->assertNull($sudahTayang->refresh()->review_reminded_at);

        // Idempoten — jalan kedua tidak menandai ulang siapa pun.
        $this->artisan('works:remind')->assertSuccessful();

        $count = Order::query()->whereNotNull('review_reminded_at')->count();
        $this->assertSame(1, $count);
    }

    private function makeOrder(string $status, ?\DateTimeInterface $expiresAt = null, string $setupMode = 'assisted'): Order
    {
        return Order::create([
            'order_code' => 'INV-TEST-'.str_pad((string) Order::count(), 4, '0', STR_PAD_LEFT),
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'setup_mode' => $setupMode,
            'status' => $status,
            'amount' => 149000,
            'assisted_fee' => $setupMode === 'assisted' ? 50000 : 0,
            'work_status' => 'todo',
            'unique_amount' => 149317,
            'expires_at' => $expiresAt,
        ]);
    }

    private function makeInvitation(Order $order, ?string $slug = null, string $status = 'draft'): Invitation
    {
        return Invitation::create([
            'user_id' => $order->user_id,
            'template_id' => $order->template_id,
            'order_id' => $order->id,
            'title' => 'Undangan Assisted',
            'slug' => $slug ?? 'undangan-assisted-uji',
            'status' => $status,
        ]);
    }

    private function makeTemplate(): Template
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan-uji-flow']);

        return Template::create([
            'name' => 'Khitan Classic — Uji Flow',
            'slug' => 'khitan-classic-uji-flow',
            'folder_path' => 'khitan-classic',
            'category_id' => $category->id,
            'price' => 99000,
            'settings_schema' => [
                'groups' => [
                    ['id' => 'anak', 'label' => 'Anak', 'fields' => [
                        ['key' => 'child.name', 'label' => 'Nama Anak', 'type' => 'text', 'required' => true],
                        ['key' => 'parents.father', 'label' => 'Ayah', 'type' => 'text'],
                    ]],
                    ['id' => 'acara', 'label' => 'Acara', 'fields' => [
                        ['key' => 'event.dateISO', 'label' => 'Tanggal', 'type' => 'datetime-local'],
                        ['key' => 'event.address', 'label' => 'Alamat', 'type' => 'textarea'],
                        ['key' => 'event.mapsUrl', 'label' => 'Maps', 'type' => 'url'],
                    ]],
                    ['id' => 'rsvp', 'label' => 'RSVP', 'fields' => [
                        ['key' => 'rsvp.waNumber', 'label' => 'WA RSVP', 'type' => 'text'],
                        ['key' => 'sender.host', 'label' => 'Host', 'type' => 'text'],
                    ]],
                    ['id' => 'fitur', 'label' => 'Fitur', 'fields' => [
                        ['key' => 'features.gallery', 'label' => 'Galeri', 'type' => 'switch'],
                        ['key' => 'features.rsvp', 'label' => 'RSVP', 'type' => 'switch'],
                    ]],
                ],
            ],
            'is_active' => true,
        ]);
    }
}
