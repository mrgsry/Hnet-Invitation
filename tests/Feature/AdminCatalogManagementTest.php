<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customer = User::create([
            'name' => 'Customer Biasa',
            'email' => 'customer-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    private function validSchema(): string
    {
        return json_encode([
            'groups' => [
                ['id' => 'anak', 'label' => 'Data Anak', 'fields' => [
                    ['key' => 'child.name', 'label' => 'Nama Anak', 'type' => 'text'],
                ]],
            ],
        ]);
    }

    public function test_admin_membuat_kategori_dengan_slug_otomatis(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/kategori', [
            'name' => 'Ulang Tahun',
            'slug' => '',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Ulang Tahun')->first();
        $this->assertNotNull($category);
        $this->assertSame('ulang-tahun', $category->slug);
        $this->assertTrue($category->is_active);
    }

    public function test_slug_kategori_duplikat_ditolak(): void
    {
        Category::create(['name' => 'Aqiqah', 'slug' => 'aqiqah']);

        $this->actingAs($this->admin)->post('/admin/kategori', [
            'name' => 'Aqiqah Lain',
            'slug' => 'aqiqah',
        ])->assertSessionHasErrors('slug');
    }

    public function test_hapus_kategori_ditolak_bila_masih_punya_template(): void
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);
        Template::create([
            'category_id' => $category->id,
            'name' => 'Tema Uji',
            'slug' => 'tema-uji',
        ]);

        $this->actingAs($this->admin)
            ->delete('/admin/kategori/'.$category->id)
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_customer_ditolak_di_semua_halaman_admin(): void
    {
        $this->actingAs($this->customer)->get('/admin/template')->assertForbidden();
        $this->actingAs($this->customer)->get('/admin/kategori')->assertForbidden();
        $this->actingAs($this->customer)->get('/admin/customer')->assertForbidden();
        $this->actingAs($this->customer)->get('/admin/pengaturan')->assertForbidden();
    }

    public function test_admin_membuat_template_lengkap_dengan_thumbnail(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);

        $response = $this->actingAs($this->admin)->post('/admin/template', [
            'category_id' => $category->id,
            'name' => 'Khitan Classic Baru',
            'slug' => '',
            'folder_path' => 'khitan-classic',
            'price' => '149000',
            'discount_price' => '119000',
            'description' => 'Tema uji',
            'sort_order' => '5',
            'is_active' => '1',
            'is_featured' => '1',
            'settings_schema' => $this->validSchema(),
            'thumbnail' => UploadedFile::fake()->image('cover.png', 600, 800)->size(200),
        ]);

        $response->assertRedirect(route('admin.templates.index'));

        $template = Template::where('slug', 'khitan-classic-baru')->first();
        $this->assertNotNull($template);
        $this->assertTrue($template->is_featured);
        $this->assertSame('khitan-classic', $template->folder_path);
        $this->assertStringStartsWith('storage/uploads/templates/', $template->thumbnail_path);

        Storage::disk('public')->assertExists(str_replace('storage/', '', $template->thumbnail_path));
    }

    public function test_schema_bukan_json_ditolak(): void
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);

        $this->actingAs($this->admin)->post('/admin/template', [
            'category_id' => $category->id,
            'name' => 'Tema Rusak',
            'folder_path' => 'khitan-classic',
            'price' => '100000',
            'settings_schema' => '{groups: bukan-json}',
        ])->assertSessionHasErrors('settings_schema');
    }

    public function test_schema_struktur_tanpa_fields_ditolak(): void
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);

        $this->actingAs($this->admin)->post('/admin/template', [
            'category_id' => $category->id,
            'name' => 'Tema Rusak 2',
            'folder_path' => 'khitan-classic',
            'price' => '100000',
            'settings_schema' => json_encode(['groups' => [['id' => 'x', 'label' => 'X']]]),
        ])->assertSessionHasErrors('settings_schema');
    }

    public function test_harga_promo_harus_lebih_kecil_dari_harga(): void
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);

        $this->actingAs($this->admin)->post('/admin/template', [
            'category_id' => $category->id,
            'name' => 'Tema Promo',
            'folder_path' => 'khitan-classic',
            'price' => '100000',
            'discount_price' => '100000',
        ])->assertSessionHasErrors('discount_price');
    }

    public function test_hapus_template_ditolak_bila_dipakai(): void
    {
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);
        $template = Template::create([
            'category_id' => $category->id,
            'name' => 'Tema Uji',
            'slug' => 'tema-uji-'.uniqid(),
        ]);

        \App\Models\Invitation::create([
            'user_id' => $this->customer->id,
            'template_id' => $template->id,
            'slug' => 'uji-inv-'.uniqid(),
            'title' => 'Undangan Uji',
            'child_name' => 'Anak Uji',
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin)
            ->delete('/admin/template/'.$template->id)
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('templates', ['id' => $template->id]);
    }
}
