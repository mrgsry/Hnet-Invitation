<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\InvitationMessage;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Buku tamu undangan publik: POST /{slug}/ucapan (ucapan/doa + reservasi
 * kehadiran), injeksi `messages`/`messagesSummary` ke tema, dan meta
 * undangan pernikahan.
 */
class InvitationMessageTest extends TestCase
{
    use RefreshDatabase;

    private Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::create([
            'name' => 'Keluarga Uji',
            'email' => 'buku-tamu@khitan.test',
            'password' => bcrypt('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Pernikahan', 'slug' => 'pernikahan']);
        $template = Template::create([
            'category_id' => $category->id,
            'name' => 'KhitanClassic',
            'slug' => 'khitan-classic',
            'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'slug' => 'rizky-larasati-abc123',
            'title' => 'Undangan Pernikahan',
            'child_name' => 'Rizky & Larasati',
            'event_date' => '2027-01-27 09:00:00',
            'address' => 'Gedung Serbaguna Melati, Bandung',
            'data' => ['event' => ['type' => 'pernikahan', 'dayLabel' => 'Rabu, 27 Januari 2027']],
            'features' => [
                'countdown' => true, 'music' => false, 'amplop' => true,
                'rsvp' => true, 'gallery' => true, 'coverLock' => true,
                'autoScroll' => false, 'komentar' => true, 'reservasi' => true,
            ],
            'host_name' => 'Keluarga Rizky & Larasati',
            'status' => 'published',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'guest_name' => 'Bapak Hasan',
            'attendance' => 'hadir',
            'message' => 'Barakallah, semoga menjadi keluarga sakinah mawaddah warahmah.',
        ], $overrides);
    }

    public function test_tamu_mengirim_ucapan_dan_reservasi_lewat_json(): void
    {
        $response = $this->postJson('/'.$this->invitation->slug.'/ucapan', $this->payload());

        $response->assertCreated();
        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('message.name', 'Bapak Hasan');
        $response->assertJsonPath('message.attendance', 'hadir');
        $response->assertJsonPath('message.attendanceLabel', 'Hadir');
        $response->assertJsonPath('summary.hadir', 1);
        $response->assertJsonPath('summary.total', 1);

        $stored = InvitationMessage::query()->firstOrFail();

        $this->assertSame($this->invitation->id, $stored->invitation_id);
        $this->assertSame('Bapak Hasan', $stored->guest_name);
        $this->assertTrue($stored->is_approved);
        // IP tamu tidak boleh tersimpan mentah.
        $this->assertNotNull($stored->ip_hash);
        $this->assertSame(64, strlen((string) $stored->ip_hash));
        $this->assertStringNotContainsString('127.0.0.1', (string) $stored->ip_hash);
    }

    public function test_validasi_gagal_tanpa_kehadiran_maupun_ucapan(): void
    {
        $response = $this->postJson('/'.$this->invitation->slug.'/ucapan', [
            'guest_name' => 'Bapak Hasan',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['message']);
        $this->assertSame(0, InvitationMessage::query()->count());
    }

    public function test_nama_wajib_diisi_dan_status_kehadiran_divalidasi(): void
    {
        $this->postJson('/'.$this->invitation->slug.'/ucapan', ['message' => 'Tanpa nama'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['guest_name']);

        $this->postJson('/'.$this->invitation->slug.'/ucapan', $this->payload(['attendance' => 'mungkin']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['attendance']);

        $this->assertSame(0, InvitationMessage::query()->count());
    }

    public function test_honeypot_website_terisi_ditolak(): void
    {
        $this->postJson('/'.$this->invitation->slug.'/ucapan', $this->payload(['website' => 'https://spam.example']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['website']);

        $this->assertSame(0, InvitationMessage::query()->count());
    }

    public function test_undangan_draft_menghasilkan_404(): void
    {
        $this->invitation->update(['status' => 'draft']);

        $this->postJson('/'.$this->invitation->slug.'/ucapan', $this->payload())->assertNotFound();
        $this->assertSame(0, InvitationMessage::query()->count());
    }

    public function test_throttle_6_kirim_per_menit(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/'.$this->invitation->slug.'/ucapan', $this->payload(['guest_name' => 'Tamu '.$i]))
                ->assertCreated();
        }

        $this->postJson('/'.$this->invitation->slug.'/ucapan', $this->payload(['guest_name' => 'Tamu spam']))
            ->assertStatus(429);

        $this->assertSame(6, InvitationMessage::query()->count());
    }

    public function test_form_tanpa_javascript_redirect_dengan_flash(): void
    {
        $response = $this->post('/'.$this->invitation->slug.'/ucapan', $this->payload());

        $response->assertRedirect('/'.$this->invitation->slug.'#ucapan');
        $response->assertSessionHas('message_status');
        $this->assertSame(1, InvitationMessage::query()->count());
    }

    public function test_renderer_menyuntikkan_ucapan_approved_dan_ringkasan(): void
    {
        InvitationMessage::create([
            'invitation_id' => $this->invitation->id,
            'guest_name' => 'Tamu Hadir',
            'attendance' => 'hadir',
            'message' => 'Selamat menempuh hidup baru.',
            'is_approved' => true,
        ]);
        InvitationMessage::create([
            'invitation_id' => $this->invitation->id,
            'guest_name' => 'Tamu Ragu',
            'attendance' => 'ragu',
            'message' => null,
            'is_approved' => true,
        ]);
        InvitationMessage::create([
            'invitation_id' => $this->invitation->id,
            'guest_name' => 'Tamu Disembunyikan',
            'attendance' => 'hadir',
            'message' => 'Belum lolos moderasi.',
            'is_approved' => false,
        ]);

        $config = app(InvitationRenderer::class)->buildConfig($this->invitation->fresh());

        $names = array_column($config['messages'], 'name');
        $this->assertContains('Tamu Hadir', $names);
        $this->assertContains('Tamu Ragu', $names);
        $this->assertNotContains('Tamu Disembunyikan', $names);

        $this->assertSame(
            ['hadir' => 1, 'tidak_hadir' => 0, 'ragu' => 1, 'total' => 2],
            $config['messagesSummary']
        );
    }

    public function test_fitur_buku_tamu_mati_tidak_menyuntikkan_ucapan(): void
    {
        InvitationMessage::create([
            'invitation_id' => $this->invitation->id,
            'guest_name' => 'Tamu Hadir',
            'attendance' => 'hadir',
            'message' => 'Ucapan uji.',
        ]);

        $this->invitation->update(['features' => [
            'komentar' => false, 'reservasi' => false,
        ]]);

        $config = app(InvitationRenderer::class)->buildConfig($this->invitation->fresh());

        // Fitur mati → tidak ada ucapan maupun ringkasan yang disuntikkan.
        $this->assertSame([], $config['messages']);
        $this->assertSame(['hadir' => 0, 'tidak_hadir' => 0, 'ragu' => 0, 'total' => 0], $config['messagesSummary']);

        // Ringkasan langsung (dipakai respons JSON) tetap membaca data approved.
        $this->assertSame(
            ['hadir' => 1, 'tidak_hadir' => 0, 'ragu' => 0, 'total' => 1],
            app(InvitationRenderer::class)->messageSummary($this->invitation->fresh())
        );
    }

    public function test_meta_undangan_pernikahan_dan_ucapan_ikut_terender(): void
    {
        InvitationMessage::create([
            'invitation_id' => $this->invitation->id,
            'guest_name' => 'Bapak Hasan',
            'attendance' => 'hadir',
            'message' => 'Semoga menjadi keluarga yang penuh berkah.',
        ]);

        $response = $this->get('/'.$this->invitation->slug);

        $response->assertOk();
        $response->assertSee('Undangan Pernikahan — Rizky &amp; Larasati', false);
        $response->assertSee('"messages":[', false);
        $response->assertSee('Semoga menjadi keluarga yang penuh berkah.', false);
    }

    public function test_meta_khitanan_tetap_default_untuk_tipe_lain(): void
    {
        $this->invitation->update([
            'data' => ['event' => ['type' => 'khitanan']],
            'child_name' => 'Rafa Aditya',
        ]);

        $this->get('/'.$this->invitation->slug)
            ->assertOk()
            ->assertSee('Undangan Khitanan — Rafa Aditya', false);
    }
}
