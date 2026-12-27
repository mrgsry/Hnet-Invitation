<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Tamu & broadcast WA (docs/07 §5): tambah manual, import CSV dengan laporan
 * per baris, retoken, tandai terkirim, ekspor, dan generator link wa.me.
 */
class CustomerGuestBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Invitation $invitation;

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

        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan-tamu']);

        $template = Template::create([
            'name' => 'Khitan Classic — Tamu',
            'slug' => 'khitan-classic-tamu',
            'folder_path' => 'khitan-classic',
            'category_id' => $category->id,
            'price' => 99000,
            'settings_schema' => ['groups' => []],
            'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'user_id' => $this->customer->id,
            'template_id' => $template->id,
            'title' => 'Undangan Addar',
            'slug' => 'undangan-addar-tamu1',
            'status' => 'draft',
            'child_name' => 'Addar Quthni Poldi',
            'host_name' => 'Keluarga Nurhadi',
            'event_date' => '2027-01-02 08:00:00',
            'address' => 'Jl. Merdeka No. 1',
        ]);
    }

    private function actingCustomer(): static
    {
        return $this->actingAs($this->customer);
    }

    public function test_tamu_bisa_ditambah_manual_dengan_normalisasi_wa(): void
    {
        $this->actingCustomer()
            ->post(route('customer.guest.store', $this->invitation), [
                'name' => 'Bapak Ahmad',
                'wa_number' => '0812-3456-7890',
            ])
            ->assertRedirect();

        $guest = InvitationGuest::query()->where('invitation_id', $this->invitation->id)->firstOrFail();
        $this->assertSame('Bapak Ahmad', $guest->name);
        $this->assertSame('6281234567890', $guest->wa_number);
        $this->assertSame(36, strlen((string) $guest->token));
    }

    public function test_import_csv_melaporkan_baris_dilewati_dan_duplikat(): void
    {
        Storage::fake('public');

        $csv = "Nama,WA\nBudi Santoso,08123456789\n,Dua\nBudi Santoso,08123456789\nCitra Dewi,08999999999\n";

        $this->actingCustomer()
            ->post(route('customer.guest.import', $this->invitation), [
                'csv' => UploadedFile::fake()->createWithContent('tamu.csv', $csv),
            ])
            ->assertRedirect();

        $report = session('import_report');
        $this->assertSame(2, $report['added']);
        $this->assertSame(
            ['baris 3: nama kosong', 'baris 4: duplikat (Budi Santoso)'],
            $report['skipped']
        );

        $this->assertSame(2, $this->invitation->guests()->count());
        $this->assertSame('628123456789', $this->invitation->guests()->where('name', 'Budi Santoso')->value('wa_number'));
    }

    public function test_retoken_menonaktifkan_link_lama(): void
    {
        $guest = $this->invitation->guests()->create([
            'name' => 'Rina',
            'token' => '11111111-2222-3333-4444-555555555555',
        ]);

        $this->actingCustomer()
            ->post(route('customer.guest.retoken', [$this->invitation, $guest]))
            ->assertRedirect();

        $guest->refresh();
        $this->assertNotSame('11111111-2222-3333-4444-555555555555', $guest->token);
    }

    public function test_tandai_terkirim_dan_ekspor_csv(): void
    {
        $guest = $this->invitation->guests()->create([
            'name' => 'Rina',
            'token' => '11111111-2222-3333-4444-555555555555',
        ]);

        $this->actingCustomer()
            ->post(route('customer.guest.mark-sent', $this->invitation), [
                'ids' => [$guest->id],
            ])
            ->assertRedirect();

        $this->assertTrue($guest->refresh()->is_sent);
        $this->assertNotNull($guest->sent_at);

        $export = $this->actingCustomer()->get(route('customer.guest.export', $this->invitation));
        $export->assertOk();
        $this->assertStringContainsString('Rina', (string) $export->streamedContent());
    }

    public function test_broadcast_links_menyusun_wa_me_dengan_placeholder_terisi(): void
    {
        $guest = $this->invitation->guests()->create([
            'name' => 'Rina',
            'wa_number' => '08123456789',
            'token' => '11111111-2222-3333-4444-555555555555',
        ]);

        $message = 'Halo {nama}, undangan {anak} pada {tanggal} di {lokasi} — {link}. Ayo!';

        $response = $this->actingCustomer()
            ->postJson(route('customer.broadcast.links', $this->invitation), [
                'message' => $message,
                'filter' => 'unsent',
            ]);

        $response->assertOk()->assertJsonCount(1, 'links');

        $link = $response->json('links.0');
        $this->assertSame($guest->id, $link['id']);
        $this->assertStringStartsWith('https://wa.me/628123456789?text=', $link['url']);

        // Template pesan tersimpan per undangan (data.broadcast_template).
        $this->assertSame($message, data_get($this->invitation->refresh()->data, 'broadcast_template'));

        // Placeholder {nama}, {anak}, {link} terisi personal (URL-encoded).
        $decoded = urldecode($link['url']);
        $this->assertStringContainsString('Halo Rina', $decoded);
        $this->assertStringContainsString('/'.$this->invitation->slug.'/t/'.$guest->token, $decoded);
        $this->assertStringContainsString('Addar Quthni Poldi', $decoded);
    }

    public function test_semua_halaman_customer_ter_render(): void
    {
        $guest = $this->invitation->guests()->create([
            'name' => 'Rina',
            'token' => '11111111-2222-3333-4444-555555555555',
        ]);

        $this->actingCustomer()->get(route('customer.dashboard'))->assertOk();
        $this->actingCustomer()->get(route('customer.order.index'))->assertOk();
        $this->actingCustomer()->get(route('customer.invitation.show', $this->invitation))->assertOk();
        $this->actingCustomer()->get(route('customer.invitation.edit', $this->invitation))->assertOk();
        $this->actingCustomer()->get(route('customer.invitation.publish.show', $this->invitation))->assertOk();
        $this->actingCustomer()->get(route('customer.invitation.preview', $this->invitation))->assertOk();
        $this->actingCustomer()->get(route('customer.gallery.index', $this->invitation))->assertOk();
        $this->actingCustomer()->get(route('customer.guest.index', $this->invitation))->assertOk();
        $this->actingCustomer()->get(route('customer.broadcast.index', $this->invitation))->assertOk();
    }

    public function test_tamu_dan_broadcast_tidak_bisa_diakses_customer_lain(): void
    {
        $guest = $this->invitation->guests()->create([
            'name' => 'Rina',
            'token' => '11111111-2222-3333-4444-555555555555',
        ]);

        $stranger = User::create([
            'name' => 'Orang Asing', 'email' => 'stranger@example.test', 'password' => bcrypt('password123'),
            'role' => 'customer', 'is_active' => true,
        ]);

        $this->actingAs($stranger)->get(route('customer.guest.index', $this->invitation))->assertNotFound();
        $this->actingAs($stranger)
            ->postJson(route('customer.broadcast.links', $this->invitation), ['message' => 'halo'])
            ->assertNotFound();
        $this->actingAs($stranger)
            ->post(route('customer.guest.retoken', [$this->invitation, $guest]))
            ->assertNotFound();
    }
}
