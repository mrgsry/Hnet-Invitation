<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $khitanan;

    private Category $aqiqah;

    private Template $featured;

    private Template $trial;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Keluarga Uji',
            'email' => 'uji-katalog@khitan.test',
            'password' => bcrypt('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->khitanan = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);
        $this->aqiqah = Category::create(['name' => 'Aqiqah', 'slug' => 'aqiqah']);

        // Template featured + promo: Rp 149.000 → Rp 119.000.
        $this->featured = Template::create([
            'category_id' => $this->khitanan->id,
            'name' => 'KhitanClassic',
            'slug' => 'khitan-classic',
            'folder_path' => 'khitan-classic',
            'description' => 'Template klaster hijau emas untuk uji katalog.',
            'price' => '149000',
            'discount_price' => '119000',
            'settings_schema' => [
                ['group' => 'anak', 'label' => 'Data Anak', 'fields' => []],
                ['group' => 'fitur', 'label' => 'Fitur & RSVP', 'fields' => []],
            ],
            'is_active' => true,
            'is_featured' => true,
            'is_free_trial' => false,
            'sort_order' => 1,
        ]);

        // Template trial memakai tema sama, gratis.
        $this->trial = Template::create([
            'category_id' => $this->khitanan->id,
            'name' => 'KhitanLite',
            'slug' => 'khitan-lite',
            'folder_path' => 'khitan-classic',
            'description' => 'Versi coba gratis.',
            'price' => '0',
            'is_active' => true,
            'is_featured' => false,
            'is_free_trial' => true,
            'sort_order' => 2,
        ]);
    }

    public function test_landing_menampilkan_hero_unggulan_dan_portofolio(): void
    {
        // Portofolio: undangan demo published bertanda is_portfolio.
        Invitation::create([
            'user_id' => $this->owner->id,
            'template_id' => $this->featured->id,
            'slug' => 'undangan-demo-abc',
            'title' => 'Tasyakuran Khitanan Rafa',
            'child_name' => 'Rafa Aditya',
            'child_nickname' => 'Rafa',
            'event_date' => '2027-01-16 08:00:00',
            'address' => 'Jl. Uji No. 1',
            'host_name' => 'Keluarga Pratama',
            'status' => 'published',
            'is_portfolio' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Tayang dalam 30 Menit', false);
        $response->assertSee('Lihat Template', false);
        $response->assertSee('KhitanClassic', false);
        $response->assertSee('Cara Kerja', false);
        $response->assertSee('Tasyakuran Khitanan Rafa', false);
    }

    public function test_katalog_hanya_menampilkan_template_aktif(): void
    {
        Template::create([
            'category_id' => $this->khitanan->id,
            'name' => 'TemplateMati',
            'slug' => 'template-mati',
            'is_active' => false,
        ]);

        $response = $this->get('/katalog');

        $response->assertOk();
        $response->assertSee('KhitanClassic', false);
        $response->assertSee('KhitanLite', false);
        $response->assertDontSee('TemplateMati', false);
    }

    public function test_katalog_filter_kategori_dan_pencarian(): void
    {
        Template::create([
            'category_id' => $this->aqiqah->id,
            'name' => 'AqiqahManis',
            'slug' => 'aqiqah-manis',
            'is_active' => true,
        ]);

        // Filter kategori.
        $this->get('/katalog?kategori=aqiqah')
            ->assertOk()
            ->assertSee('AqiqahManis', false)
            ->assertDontSee('KhitanClassic</h3>', false);

        // Pencarian nama.
        $this->get('/katalog?q='.urlencode('classic'))
            ->assertOk()
            ->assertSee('KhitanClassic</h3>', false)
            ->assertDontSee('KhitanLite</h3>', false);
    }

    public function test_katalog_urut_termurah_mendahulukan_harga_promo(): void
    {
        Template::create([
            'category_id' => $this->khitanan->id,
            'name' => 'MahalPrestis',
            'slug' => 'mahal-prestis',
            'price' => '900000',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $content = $this->get('/katalog?urut=termurah')->getContent();

        // KhitanClassic (promo 119rb) < KhitanLite (0 → Gratis) < MahalPrestis.
        $this->assertNotFalse($posClassic = mb_strpos($content, 'KhitanClassic'));
        $this->assertNotFalse($posLite = mb_strpos($content, 'KhitanLite'));
        $this->assertNotFalse($posMahal = mb_strpos($content, 'MahalPrestis'));
        $this->assertLessThan($posLite, $posClassic);
        $this->assertLessThan($posMahal, $posLite);
    }

    public function test_kartu_menampilkan_badge_trial_dan_promo(): void
    {
        $response = $this->get('/katalog');

        $response->assertOk();
        $response->assertSee('Trial Gratis', false);
        $response->assertSee('Promo', false);
        $response->assertSee('Rp 119.000', false);
        $response->assertSee('Rp 149.000', false);
        $response->assertSee('Gratis', false);
    }

    public function test_landing_hero_memakai_video_gift_sebagai_pengganti_cover(): void
    {
        // Hero landing: video gift jadi latar kanan full-bleed (veil .ds-hero-fade), bukan cover template.
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<video data-autoplay-video', false);
        $response->assertSee('storage/img/bg-gift.mp4', false);
        $response->assertSee('storage/img/bg-gift-poster.jpg', false);
        $response->assertSee('ds-hero-fade', false);
        $response->assertSee('undangan sudah tayang', false);
    }

    public function test_katalog_tetap_memakai_cover_template(): void
    {
        // Katalog tidak ikut memakai video gift — kartu & sorotan tetap menampilkan cover template.
        $response = $this->get('/katalog');

        $response->assertOk();
        $response->assertDontSee('bg-gift.mp4', false);
        $response->assertSee('Pratinjau desain KhitanClassic', false);
    }

    public function test_detail_template_menampilkan_harga_fitur_dan_iframe(): void
    {
        $response = $this->get('/template/khitan-classic');

        $response->assertOk();
        $response->assertSee('KhitanClassic', false);
        $response->assertSee('Rp 119.000', false);
        $response->assertSee('Rp 149.000', false);
        $response->assertSee('Data Anak', false);
        $response->assertSee('Buat Undangan Sekarang', false);
        $response->assertSee('/preview/khitan-classic', false);
        $response->assertSee('/register?redirect='.urlencode('/app/pesan/khitan-classic'), false);
    }

    public function test_detail_template_nonaktif_menghasilkan_404(): void
    {
        Template::create([
            'category_id' => $this->khitanan->id,
            'name' => 'TemplateMati',
            'slug' => 'template-mati',
            'is_active' => false,
        ]);

        $this->get('/template/template-mati')->assertNotFound();
    }

    public function test_preview_menampilkan_banner_dan_noindex(): void
    {
        Invitation::create([
            'user_id' => $this->owner->id,
            'template_id' => $this->featured->id,
            'slug' => 'undangan-demo-abc',
            'title' => 'Tasyakuran Khitanan Rafa',
            'child_name' => 'Rafa',
            'event_date' => '2027-01-16 08:00:00',
            'address' => 'Jl. Uji No. 1',
            'status' => 'published',
            'is_portfolio' => true,
        ]);

        $response = $this->get('/preview/khitan-classic');

        $response->assertOk();
        $response->assertSee('noindex, nofollow', false);
        $response->assertSee('Ini contoh dengan data palsu', false);
        $response->assertSee('/template/khitan-classic', false);
    }

    public function test_preview_tanpa_undangan_demo_menghasilkan_404(): void
    {
        $this->get('/preview/khitan-lite')->assertNotFound();
    }

    public function test_slug_tak_dikenal_menghasilkan_404_ramah(): void
    {
        $response = $this->get('/undangan-ngarang-123');

        $response->assertNotFound();
        $response->assertSee('Lihat Katalog Template', false);
    }

    public function test_route_undangan_tidak_tersedia_menghasilkan_404(): void
    {
        $this->get('/undangan-tidak-tersedia')->assertNotFound();
    }
}
