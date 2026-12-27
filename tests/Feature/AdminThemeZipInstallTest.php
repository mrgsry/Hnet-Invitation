<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationRenderer;
use App\Services\ThemeDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

/**
 * Alur admin memasang/mengupdate/menghapus tema undangan dari ZIP
 * (docs/04 §3, docs/06 §7). Folder tema nyata dibuat di resources/views
 * dan public/templates — selalu dibersihkan di tearDown.
 */
class AdminThemeZipInstallTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Category $category;

    /** @var array<int, string> */
    private array $folders = [];

    /** @var array<int, string> */
    private array $zips = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Tema',
            'email' => 'admin-tema-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customer = User::create([
            'name' => 'Customer Tema',
            'email' => 'customer-tema-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);
    }

    protected function tearDown(): void
    {
        foreach ($this->folders as $folder) {
            File::deleteDirectory(resource_path("views/templates/{$folder}"));
            File::deleteDirectory(public_path("templates/{$folder}"));
            File::deleteDirectory(storage_path("app/theme-backup/{$folder}"));
            ThemeDefaults::forget($folder);
        }

        foreach ($this->zips as $zip) {
            @unlink($zip);
        }

        parent::tearDown();
    }

    private function newFolder(): string
    {
        $folder = 'uji-zip-'.substr(uniqid(), -8);
        $this->folders[] = $folder;

        return $folder;
    }

    private function makeZip(array $files): string
    {
        $path = storage_path('framework/testing/tema-'.uniqid('', true).'.zip');
        File::ensureDirectoryExists(dirname($path));
        @unlink($path);
        $this->zips[] = $path;

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        return $path;
    }

    /**
     * Berkas tema valid minimal: manifest + views/index.blade.php + satu aset.
     *
     * @return array<string, string>
     */
    private function themeFiles(
        string $folder,
        string $version = '1.0.0',
        string $schemaKey = 'child.name',
        string $description = 'Tema uji.',
        string $prefix = '',
    ): array {
        $manifest = [
            'folder' => $folder,
            'name' => 'Tema Uji '.$folder,
            'version' => $version,
            'description' => $description,
            'defaults' => [
                'child' => ['name' => 'Ananda Tema'],
                'zipTest' => ['marker' => 'MARKER-ZIP-123'],
            ],
            'settings_schema' => ['groups' => [
                ['id' => 'anak', 'label' => 'Data Anak', 'fields' => [
                    ['key' => $schemaKey, 'label' => 'Nama Anak', 'type' => 'text'],
                ]],
            ]],
        ];

        return [
            $prefix.'template.json' => (string) json_encode($manifest, JSON_UNESCAPED_SLASHES),
            $prefix.'views/index.blade.php' => '<!DOCTYPE html><html><body><h1>{{ $config["child"]["name"] ?? "" }}</h1><em>{{ $config["zipTest"]["marker"] ?? "" }}</em></body></html>',
            $prefix.'public/css/tema.css' => 'body{color:#123456}',
        ];
    }

    private function postZip(
        string $folder,
        string $version = '1.0.0',
        string $schemaKey = 'child.name',
        string $description = 'Tema uji.',
        string $prefix = '',
    ) {
        $zipPath = $this->makeZip($this->themeFiles($folder, $version, $schemaKey, $description, $prefix));

        return $this->actingAs($this->admin)->post(route('admin.templates.zip-install'), [
            'theme_zip' => new UploadedFile($zipPath, 'tema.zip', 'application/zip', null, true),
        ]);
    }

    public function test_guest_dan_customer_tidak_boleh_pasang_zip(): void
    {
        $folder = $this->newFolder();
        $zipPath = $this->makeZip($this->themeFiles($folder));

        $this->post(route('admin.templates.zip-install'), [
            'theme_zip' => new UploadedFile($zipPath, 'tema.zip', 'application/zip', null, true),
        ])->assertRedirect('/login');

        $this->actingAs($this->customer)->post(route('admin.templates.zip-install'), [
            'theme_zip' => new UploadedFile($zipPath, 'tema.zip', 'application/zip', null, true),
        ])->assertForbidden();

        $this->assertDirectoryDoesNotExist(resource_path("views/templates/{$folder}"));
    }

    public function test_admin_pasang_zip_baru_didaftarkan_sebagai_draft(): void
    {
        $folder = $this->newFolder();

        $response = $this->postZip($folder);
        $template = Template::where('folder_path', $folder)->firstOrFail();

        $response->assertRedirect(route('admin.templates.edit', $template));
        $this->assertStringContainsString('terpasang', (string) session('status'));

        $this->assertFileExists(resource_path("views/templates/{$folder}/index.blade.php"));
        $this->assertFileExists(resource_path("views/templates/{$folder}/template.json"));
        $this->assertFileExists(public_path("templates/{$folder}/css/tema.css"));

        $this->assertSame('Tema Uji '.$folder, $template->name);
        $this->assertSame(Str::slug($template->name), $template->slug);
        $this->assertSame($this->category->id, $template->category_id);
        $this->assertFalse($template->is_active);
        $this->assertEquals(0, (float) $template->price);
        $this->assertSame('child.name', $template->settings_schema['groups'][0]['fields'][0]['key']);

        $this->assertSame(
            ['child' => ['name' => 'Ananda Tema'], 'zipTest' => ['marker' => 'MARKER-ZIP-123']],
            ThemeDefaults::for($folder)
        );
    }

    public function test_tema_zip_terpasang_bisa_dirender_dengan_default_manifest(): void
    {
        $folder = $this->newFolder();
        $this->postZip($folder)->assertRedirect();

        $template = Template::where('folder_path', $folder)->firstOrFail();
        $template->update(['is_active' => true]);

        $owner = User::create([
            'name' => 'Keluarga Uji',
            'email' => 'owner-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $invitation = Invitation::create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'slug' => 'undangan-zip-'.uniqid(),
            'title' => 'Undangan Uji Zip',
            'child_name' => 'Rafa Aditya',
            'child_nickname' => 'Rafa',
            'event_date' => '2027-01-16 08:00:00',
            'address' => 'Jl. Uji No. 1, Sukabumi',
            'status' => 'published',
        ]);

        $config = app(InvitationRenderer::class)->buildConfig($invitation);
        $this->assertSame('MARKER-ZIP-123', $config['zipTest']['marker']);
        $this->assertSame('Rafa Aditya', $config['child']['name']);

        $this->get('/'.$invitation->slug)
            ->assertOk()
            ->assertSee('Rafa Aditya', false)
            ->assertSee('MARKER-ZIP-123', false);
    }

    public function test_zip_dengan_folder_induk_tunggal_dinormalisasi(): void
    {
        $folder = $this->newFolder();

        $this->postZip($folder, '1.0.0', 'child.name', 'Tema uji.', 'tema-v1/')->assertRedirect();

        $this->assertFileExists(resource_path("views/templates/{$folder}/index.blade.php"));
        $this->assertDirectoryDoesNotExist(resource_path('views/templates/tema-v1'));
    }

    public function test_halaman_buat_template_menampilkan_panel_zip(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.templates.create'))
            ->assertOk()
            ->assertSee('Pasang Tema dari ZIP')
            ->assertSee('khitan-classic');
    }

    public function test_update_versi_lebih_baru_menyinkronkan_schema_dan_membuat_backup(): void
    {
        $folder = $this->newFolder();
        $this->postZip($folder, '1.0.0', 'child.name')->assertRedirect();

        $template = Template::where('folder_path', $folder)->firstOrFail();
        $template->update(['price' => 99000, 'is_active' => true]);

        $response = $this->postZip($folder, '1.1.0', 'child.full_name', 'Deskripsi v1.1');

        $response->assertRedirect(route('admin.templates.index'));
        $this->assertStringContainsString('diperbarui', (string) session('status'));

        $manifest = json_decode((string) file_get_contents(resource_path("views/templates/{$folder}/template.json")), true);
        $this->assertSame('1.1.0', $manifest['version']);

        $template->refresh();
        $this->assertSame('child.full_name', $template->settings_schema['groups'][0]['fields'][0]['key']);
        $this->assertSame('Deskripsi v1.1', $template->description);
        $this->assertEquals(99000, (float) $template->price);
        $this->assertTrue($template->is_active);

        $this->assertDirectoryExists(storage_path("app/theme-backup/{$folder}/views"));
        $this->assertSame(1, Template::where('folder_path', $folder)->count());
    }

    public function test_update_versi_sama_atau_lebih_lama_ditolak(): void
    {
        $folder = $this->newFolder();
        $this->postZip($folder, '1.2.0')->assertRedirect();

        $this->postZip($folder, '1.2.0')->assertSessionHasErrors('theme_zip');
        $this->postZip($folder, '1.1.9')->assertSessionHasErrors('theme_zip');

        $manifest = json_decode((string) file_get_contents(resource_path("views/templates/{$folder}/template.json")), true);
        $this->assertSame('1.2.0', $manifest['version']);
    }

    public function test_folder_tema_git_manual_tidak_bisa_ditimpa(): void
    {
        $folder = $this->newFolder();
        File::ensureDirectoryExists(resource_path("views/templates/{$folder}"));
        file_put_contents(resource_path("views/templates/{$folder}/index.blade.php"), '<html></html>');

        $this->postZip($folder)->assertSessionHasErrors('theme_zip');

        $this->assertFileDoesNotExist(resource_path("views/templates/{$folder}/template.json"));
    }

    public function test_hapus_tema_zip_ditolak_bila_dipakai_lalu_berhasil_setelah_dilepas(): void
    {
        $folder = $this->newFolder();
        $this->postZip($folder)->assertRedirect();
        $template = Template::where('folder_path', $folder)->firstOrFail();

        $this->actingAs($this->admin)
            ->delete(route('admin.templates.theme-destroy', $folder))
            ->assertSessionHasErrors();
        $this->assertDirectoryExists(resource_path("views/templates/{$folder}"));

        $template->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.templates.theme-destroy', $folder))
            ->assertRedirect(route('admin.templates.index'));

        $this->assertDirectoryDoesNotExist(resource_path("views/templates/{$folder}"));
        $this->assertDirectoryDoesNotExist(public_path("templates/{$folder}"));
        $this->assertDirectoryDoesNotExist(storage_path("app/theme-backup/{$folder}"));
    }

    public function test_hapus_folder_dilindungi_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->delete('/admin/template/tema/khitan-classic')
            ->assertSessionHasErrors();

        $this->assertDirectoryExists(resource_path('views/templates/khitan-classic'));
    }

    public function test_customer_tidak_boleh_hapus_tema(): void
    {
        $this->actingAs($this->customer)
            ->delete('/admin/template/tema/khitan-classic')
            ->assertForbidden();
    }
}
