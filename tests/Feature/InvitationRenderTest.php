<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GalleryPhoto;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationRenderTest extends TestCase
{
    use RefreshDatabase;

    private Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::create([
            'name' => 'Keluarga Uji',
            'email' => 'uji@khitan.test',
            'password' => bcrypt('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);
        $template = Template::create([
            'category_id' => $category->id,
            'name' => 'KhitanClassic',
            'slug' => 'khitan-classic',
            'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'slug' => 'undangan-uji-abc123',
            'title' => 'Undangan Uji',
            'child_name' => 'Rafa Aditya',
            'child_nickname' => 'Rafa',
            'event_date' => '2027-01-16 08:00:00',
            'address' => 'Jl. Uji No. 1, Sukabumi',
            'quote' => "Doa uji.\n\nArtinya, contoh arti.",
            'agenda' => [['time' => '08.00', 'title' => 'Tasyakuran']],
            'features' => [
                'countdown' => true, 'music' => true, 'amplop' => true,
                'rsvp' => true, 'gallery' => true, 'coverLock' => true, 'autoScroll' => false,
            ],
            'gallery' => ['1.jpg', '2.jpg'],
            'backgrounds' => ['2.jpg', '1.jpg'],
            'wa_number' => '6281234567890',
            'host_name' => 'Keluarga Uji',
            'status' => 'published',
        ]);
    }

    public function test_undangan_published_tampil_dengan_injeksi_config(): void
    {
        $response = $this->get('/'.$this->invitation->slug);

        $response->assertOk();
        $response->assertSee('window.INVITATION', false);
        $response->assertSee('Rafa Aditya', false);
        $response->assertSee('Undangan Khitanan — Rafa Aditya', false);
        $response->assertSee('templates/khitan-classic/js/app.js', false);

        $this->assertSame(1, $this->invitation->fresh()->view_count);

        // Throttle per sesi: kunjungan kedua pada sesi sama tidak menambah.
        $this->get('/'.$this->invitation->slug);
        $this->assertSame(1, $this->invitation->fresh()->view_count);
    }

    public function test_draft_dan_expired_menghasilkan_404(): void
    {
        $this->invitation->update(['status' => 'draft']);
        $this->get('/'.$this->invitation->slug)->assertNotFound();

        $this->invitation->update(['status' => 'expired']);
        $this->get('/'.$this->invitation->slug)->assertNotFound();
    }

    public function test_link_personal_menyapa_nama_tamu(): void
    {
        $guest = InvitationGuest::create([
            'invitation_id' => $this->invitation->id,
            'name' => 'Bapak Hasan',
            'token' => Str::uuid()->toString(),
        ]);

        $response = $this->get('/'.$this->invitation->slug.'/t/'.$guest->token);

        $response->assertOk();
        $response->assertSee('"guest":{"name":"Bapak Hasan"}', false);
        $this->assertSame(1, $this->invitation->fresh()->view_count);
    }

    public function test_token_tak_dikenal_fallback_ke_link_umum(): void
    {
        $this->get('/'.$this->invitation->slug.'/t/token-palsu-123')
            ->assertRedirect('/'.$this->invitation->slug);
    }

    public function test_preview_katalog_noindex_dan_view_tidak_dihitung(): void
    {
        $templateSlug = $this->invitation->template->slug;

        $response = $this->get('/preview/'.$templateSlug);

        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $this->assertSame(0, $this->invitation->fresh()->view_count);
    }

    public function test_galeri_dari_tabel_photos_memakai_url_storage(): void
    {
        GalleryPhoto::create([
            'invitation_id' => $this->invitation->id,
            'path' => 'invitations/'.$this->invitation->id.'/gallery/foto-a.jpg',
            'sort_order' => 1,
        ]);

        $config = app(InvitationRenderer::class)->buildConfig($this->invitation->fresh());

        $this->assertStringContainsString(
            '/templates/khitan-classic/assets/img/gallery/',
            $config['gallery']['folder']
        );
        $this->assertStringContainsString(
            '/storage/invitations/'.$this->invitation->id.'/gallery/foto-a.jpg',
            $config['gallery']['photos'][0]
        );

        // Latar fallback default tema (nama file polos) → URL absolut, bukan relatif.
        foreach ($config['backgrounds']['photos'] as $background) {
            $this->assertStringContainsString(
                '/templates/khitan-classic/assets/img/gallery/',
                $background
            );
        }
    }

    public function test_galeri_fallback_json_memakai_folder_aset_tema(): void
    {
        $config = app(InvitationRenderer::class)->buildConfig($this->invitation);

        // QA docs/06 §8: countdown akurat zona WIB — dateISO bawa kolom event_date.
        $this->assertSame('2027-01-16T08:00:00+07:00', $config['event']['dateISO']);
        $this->assertSame('Sabtu, 16 Januari 2027', $config['event']['dayLabel']);

        $this->assertSame(['1.jpg', '2.jpg'], $config['gallery']['photos']);
        $this->assertStringContainsString(
            '/templates/khitan-classic/assets/img/gallery',
            $config['gallery']['folder']
        );

        // Latar memakai nama file aset tema → folder galeri tema + nama file.
        $this->assertStringContainsString(
            'assets/img/gallery/2.jpg',
            $config['backgrounds']['photos'][0]
        );
    }

    public function test_xss_di_data_customer_di_escape(): void
    {
        $this->invitation->update(['child_name' => '<img src=x onerror=alert(1)>']);

        $response = $this->get('/'.$this->invitation->slug);

        $response->assertOk();
        $this->assertStringNotContainsString('<img src=x', $response->getContent());
    }

    public function test_slug_tak_ada_menghasilkan_404(): void
    {
        $this->get('/slug-ngarang')->assertNotFound();
    }
}
