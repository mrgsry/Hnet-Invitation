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
 * Alur penuh customer (docs/07): order → bukti → verifikasi admin → editor
 * → publish → unpublish. Baseline suite Fase 4 harus tetap hijau.
 */
class CustomerOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Template $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'Customer Budi',
            'email' => 'budi@example.test',
            'password' => bcrypt('password123'),
            'phone' => '628123456789',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->template = $this->makeTemplate();

        // Rekening dari settings (SettingSeeder) untuk halaman pembayaran.
        $this->seed(\Database\Seeders\SettingSeeder::class);
    }

    private function actingCustomer(): static
    {
        return $this->actingAs($this->customer);
    }

    private function makeTemplate(): Template
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan-uji']);

        return Template::create([
            'name' => 'Khitan Classic — Uji',
            'slug' => 'khitan-classic-uji',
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

    public function test_customer_dapat_order_mengisi_bukti_dan_harus_diverifikasi_admin(): void
    {
        $response = $this->actingCustomer()->get(route('customer.order.create', $this->template));
        $response->assertOk();

        $response = $this->actingCustomer()->post(route('customer.order.store', $this->template), [
            'setup_mode' => 'self_service',
            'title' => 'Undangan Addar',
        ]);

        $order = Order::query()->where('user_id', $this->customer->id)->firstOrFail();
        $response->assertRedirect(route('customer.order.show', $order));

        $this->assertSame('pending', $order->status);
        $this->assertSame('self_service', $order->setup_mode);
        $this->assertNotNull($order->unique_amount);
        $this->assertNotSame((float) $order->amount, (float) $order->unique_amount);
        $this->assertDatabaseHas('invitations', [
            'order_id' => $order->id,
            'title' => 'Undangan Addar',
            'status' => 'draft',
        ]);

        // Upload bukti → menunggu verifikasi.
        Storage::fake('public');
        $this->actingCustomer()
            ->post(route('customer.order.proof', $order), [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('waiting_verification', $order->status);
        $this->assertNotNull($order->payment_proof);

        // Order sama template kedua ditolak selama masih aktif.
        $this->actingCustomer()
            ->post(route('customer.order.store', $this->template), [
                'setup_mode' => 'self_service',
                'title' => 'Duplikat',
            ])
            ->assertSessionHasErrors();

        // Admin verifikasi → aktif + paid.
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('password123'),
            'role' => 'admin', 'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.orders.verify', $order))->assertRedirect();

        $order->refresh();
        $this->assertSame('active', $order->status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_customer_dapat_mengedit_mempublish_dan_unpublish_undangan(): void
    {
        Storage::fake('public');

        [$order, $invitation] = $this->createPaidOrder();

        // Editor customer terbuka.
        $this->actingCustomer()->get(route('customer.invitation.edit', $invitation))->assertOk();

        // Simpan grup data (kolom terstruktur + JSON) & fitur.
        $this->actingCustomer()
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

        $invitation->refresh();
        $this->assertSame('Addar Quthni Poldi', $invitation->child_name);
        $this->assertSame('Keluarga Nurhadi & Nina Gustiana', $invitation->host_name);
        $this->assertSame('https://maps.app.goo.gl/xyz', data_get($invitation->data, 'event.mapsUrl'));

        $this->actingCustomer()
            ->post(route('customer.invitation.publish', $invitation))
            ->assertRedirect(route('customer.invitation.publish.show', $invitation));

        $invitation->refresh();
        $this->assertSame('published', $invitation->status);
        $this->assertNotNull($invitation->published_at);
        $this->assertSame(
            $invitation->event_date->copy()->addDays(30)->format('Y-m-d'),
            $invitation->expires_at->format('Y-m-d')
        );

        // Tautan publik hidup; pratinjau juga 200.
        $this->get('/'.$invitation->slug)->assertOk();
        $this->actingCustomer()->get(route('customer.invitation.preview', $invitation))->assertOk();

        // Unpublish → draft; tautan publik mati (404 ramah).
        $this->actingCustomer()
            ->post(route('customer.invitation.unpublish', $invitation))
            ->assertRedirect();

        $invitation->refresh();
        $this->assertSame('draft', $invitation->status);
        $this->get('/'.$invitation->slug)->assertNotFound();
    }

    public function test_publish_ditolak_bila_kelengkapan_belum_terpenuhi(): void
    {
        [$order, $invitation] = $this->createPaidOrder();

        $this->actingCustomer()
            ->post(route('customer.invitation.publish', $invitation))
            ->assertRedirect(route('customer.invitation.publish.show', $invitation));

        $this->assertSame('draft', $invitation->refresh()->status);
    }

    public function test_trial_langsung_aktif_tanpa_pembayaran(): void
    {
        $trialCategory = Category::create(['name' => 'Trial', 'slug' => 'trial-uji']);

        $trial = Template::create([
            'name' => 'Trial Uji', 'slug' => 'trial-uji', 'folder_path' => 'khitan-classic',
            'category_id' => $trialCategory->id,
            'price' => 0, 'settings_schema' => ['groups' => []],
            'is_active' => true, 'is_free_trial' => true,
        ]);

        $this->actingCustomer()
            ->post(route('customer.order.store', $trial), [
                'setup_mode' => 'self_service',
                'title' => 'Undangan Trial',
            ])
            ->assertRedirect();

        $order = Order::query()->where('user_id', $this->customer->id)->firstOrFail();
        $this->assertSame('active', $order->status);
        $this->assertNull($order->unique_amount);
        $this->assertNull($order->expires_at);
        $this->assertNull($order->paid_at);

        // Trial tanpa tagihan (amount 0) tetap bisa dipublikasikan.
        // Data diisi langsung via model: schema template trial kosong sehingga
        // endpoint editor menolak field form — yang diuji di sini gate pembayaran.
        $invitation = $order->invitation;
        $invitation->forceFill([
            'child_name' => 'Addar Quthni Poldi',
            'event_date' => '2027-01-02 08:00:00',
            'address' => 'Kediaman keluarga, Jl. Merdeka No. 1',
            'host_name' => 'Keluarga Nurhadi & Nina Gustiana',
            'wa_number' => '6282213943355',
            'features' => ['rsvp' => true, 'gallery' => false],
            'data' => ['event' => ['mapsUrl' => 'https://maps.app.goo.gl/xyz']],
        ])->save();

        $this->actingCustomer()
            ->post(route('customer.invitation.publish', $invitation))
            ->assertRedirect(route('customer.invitation.publish.show', $invitation));

        $this->assertSame('published', $invitation->refresh()->status);
    }

    public function test_publish_ditolak_dan_popup_pembayaran_muncul_bila_belum_dibayar(): void
    {
        Storage::fake('public');

        $order = Order::create([
            'order_code' => 'INV-TEST-0002',
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'setup_mode' => 'self_service',
            'status' => 'pending',
            'amount' => 99000,
            'unique_amount' => 99317,
            'expires_at' => now()->addDay(),
        ]);

        $invitation = Invitation::create([
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'order_id' => $order->id,
            'title' => 'Undangan Addar',
            'slug' => 'undangan-addar-uji02',
            'status' => 'draft',
        ]);

        $this->fillCompleteData($invitation);

        // Data lengkap: halaman publish menampilkan popup pembayaran + nominal unik.
        $this->actingCustomer()
            ->get(route('customer.invitation.publish.show', $invitation))
            ->assertOk()
            ->assertSee('Selesaikan Pembayaran')
            ->assertSee('99.317');

        // Klik publikasi (POST) ditolak server meski checklist lengkap.
        $this->actingCustomer()
            ->post(route('customer.invitation.publish', $invitation))
            ->assertRedirect(route('customer.invitation.publish.show', $invitation))
            ->assertSessionHasErrors();

        $this->assertSame('draft', $invitation->refresh()->status);

        // Sudah unggah bukti (menunggu verifikasi) → tetap ditolak.
        $this->actingCustomer()
            ->post(route('customer.order.proof', $order), [
                'proof' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect();

        $this->assertSame('waiting_verification', $order->refresh()->status);

        $this->actingCustomer()
            ->post(route('customer.invitation.publish', $invitation))
            ->assertRedirect(route('customer.invitation.publish.show', $invitation))
            ->assertSessionHasErrors();

        $this->assertSame('draft', $invitation->refresh()->status);
    }

    public function test_customer_lain_ditolak_404(): void
    {
        [$order, $invitation] = $this->createPaidOrder();

        $stranger = User::create([
            'name' => 'Orang Asing', 'email' => 'stranger@example.test', 'password' => bcrypt('password123'),
            'role' => 'customer', 'is_active' => true,
        ]);

        $this->actingAs($stranger)->get(route('customer.invitation.edit', $invitation))->assertNotFound();
        $this->actingAs($stranger)->put(route('customer.invitation.update', $invitation), [])->assertNotFound();
        $this->actingAs($stranger)->get(route('customer.order.show', $order))->assertNotFound();
    }

    /**
     * @return array{0: Order, 1: Invitation}
     */
    private function createPaidOrder(): array
    {
        $order = Order::create([
            'order_code' => 'INV-TEST-0001',
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'setup_mode' => 'self_service',
            'status' => 'active',
            'amount' => 99000,
            'unique_amount' => 99317,
            'paid_at' => now(),
        ]);

        $invitation = Invitation::create([
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'order_id' => $order->id,
            'title' => 'Undangan Addar',
            'slug' => 'undangan-addar-uji01',
            'status' => 'draft',
        ]);

        return [$order->refresh(), $invitation];
    }

    /**
     * Isi seluruh butir checklist kelengkapan lewat endpoint editor customer.
     */
    private function fillCompleteData(Invitation $invitation): void
    {
        $this->actingCustomer()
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
    }
}
