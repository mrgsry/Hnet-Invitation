<?php

namespace Tests\Unit;

use App\Services\ThemeZipInstaller;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use ZipArchive;

/**
 * Aturan keamanan pemasang tema ZIP (docs/04 §3, docs/08):
 * zip-slip, symlink, file tersembunyi, eksekusi kode di views, aset
 * non-statis, kuota arsip, dan manifest tidak valid harus ditolak
 * SEBELUM folder aplikasi disentuh.
 */
class ThemeZipInstallerTest extends TestCase
{
    /** @var array<int, string> */
    private array $zipFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->zipFiles as $zip) {
            @unlink($zip);
        }

        parent::tearDown();
    }

    private function zip(array $files): string
    {
        $path = storage_path('framework/testing/tema-'.uniqid('', true).'.zip');
        File::ensureDirectoryExists(dirname($path));
        @unlink($path);
        $this->zipFiles[] = $path;

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        return $path;
    }

    private function manifest(string $folder, string $version = '1.0.0', array $overrides = []): string
    {
        return (string) json_encode(array_merge([
            'folder' => $folder,
            'name' => 'Tema Uji',
            'version' => $version,
            'defaults' => ['child' => ['name' => 'Ananda']],
        ], $overrides), JSON_UNESCAPED_SLASHES);
    }

    private function validFiles(string $folder, array $extra = []): array
    {
        return array_merge([
            'template.json' => $this->manifest($folder),
            'views/index.blade.php' => '<!DOCTYPE html><html><body><h1>{{ $config["child"]["name"] ?? "" }}</h1></body></html>',
            'public/css/style.css' => 'body{color:#111}',
        ], $extra);
    }

    private function assertInstallFails(string $zipPath, string $needle): void
    {
        try {
            app(ThemeZipInstaller::class)->install($zipPath);
            $this->fail('Seharusnya gagal: '.$needle);
        } catch (ValidationException $e) {
            $this->assertStringContainsString($needle, $e->errors()['theme_zip'][0] ?? '');
        }
    }

    public function test_file_bukan_zip_ditolak(): void
    {
        $path = storage_path('framework/testing/bukan-zip-'.uniqid().'.zip');
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, 'ini teks biasa, bukan arsip');
        $this->zipFiles[] = $path;

        $this->assertInstallFails($path, 'bukan arsip ZIP');
    }

    public function test_zip_tanpa_manifest_ditolak(): void
    {
        $path = $this->zip(['views/index.blade.php' => '<html></html>']);

        $this->assertInstallFails($path, 'template.json tidak ditemukan');
    }

    public function test_manifest_json_rusak_ditolak(): void
    {
        $path = $this->zip([
            'template.json' => '{bukan json',
            'views/index.blade.php' => '<html></html>',
        ]);

        $this->assertInstallFails($path, 'bukan JSON yang valid');
    }

    public function test_manifest_folder_tidak_valid_ditolak(): void
    {
        $path = $this->zip([
            'template.json' => $this->manifest('../evil'),
            'views/index.blade.php' => '<html></html>',
        ]);

        $this->assertInstallFails($path, 'Manifest "folder"');
    }

    public function test_manifest_versi_tidak_valid_ditolak(): void
    {
        $path = $this->zip([
            'template.json' => $this->manifest('tema-uji-versi', 'v1'),
            'views/index.blade.php' => '<html></html>',
        ]);

        $this->assertInstallFails($path, 'Manifest "version"');
    }

    public function test_manifest_schema_tidak_valid_ditolak(): void
    {
        $path = $this->zip([
            'template.json' => $this->manifest('tema-uji-schema', '1.0.0', [
                'settings_schema' => ['groups' => [['id' => 'anak', 'fields' => []]]],
            ]),
            'views/index.blade.php' => '<html></html>',
        ]);

        $this->assertInstallFails($path, 'settings_schema manifest tidak valid');
    }

    public function test_view_memuat_direktif_php_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-php', [
            'views/index.blade.php' => '<html>@php $x = shell_exec("id"); @endphp</html>',
        ]));

        $this->assertInstallFails($path, '@php');
    }

    public function test_view_dengan_raw_echo_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-echo', [
            'views/index.blade.php' => '<html>{!! $request->all() !!}</html>',
        ]));

        $this->assertInstallFails($path, '{!!');
    }

    public function test_view_non_blade_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-nonblade', [
            'views/partials/helper.txt' => 'teks biasa',
        ]));

        $this->assertInstallFails($path, 'hanya boleh berisi *.blade.php');
    }

    public function test_aset_php_di_public_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-shell', [
            'public/shell.php' => '<?php echo "pwn";',
        ]));

        $this->assertInstallFails($path, 'hanya aset statis');
    }

    public function test_file_tersembunyi_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-dot', [
            '.htaccess' => 'RewriteEngine On',
        ]));

        $this->assertInstallFails($path, 'file tersembunyi/terlarang');
    }

    public function test_path_traversal_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-slip', [
            '../evil.txt' => 'keluar folder',
        ]));

        $this->assertInstallFails($path, 'path traversal');
    }

    public function test_symlink_ditolak(): void
    {
        $path = storage_path('framework/testing/tema-symlink-'.uniqid().'.zip');
        File::ensureDirectoryExists(dirname($path));
        @unlink($path);
        $this->zipFiles[] = $path;

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('template.json', $this->manifest('tema-uji-symlink'));
        $zip->addFromString('views/index.blade.php', '<html></html>');
        $zip->addFromString('public/link', '/etc/passwd');
        $zip->setExternalAttributesIndex($zip->numFiles - 1, ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        $this->assertInstallFails($path, 'symlink');
    }

    public function test_folder_dilindungi_ditolak(): void
    {
        $path = $this->zip([
            'template.json' => $this->manifest('khitan-classic'),
            'views/index.blade.php' => '<html></html>',
        ]);

        $this->assertInstallFails($path, 'dilindungi');
    }

    public function test_entri_root_asing_ditolak(): void
    {
        $path = $this->zip($this->validFiles('tema-uji-root', [
            'scripts/run.sh' => 'echo hi',
        ]));

        $this->assertInstallFails($path, 'Entri tidak dikenal');
    }

    public function test_kuota_jumlah_file_dilampaui(): void
    {
        config(['platform.theme_zip.max_files' => 2]);

        $path = $this->zip($this->validFiles('tema-uji-kuota'));

        $this->assertInstallFails($path, 'melebihi batas 2 file');
    }

    public function test_kuota_ukuran_hasil_ekstrak_dilampaui(): void
    {
        config(['platform.theme_zip.max_uncompressed_mb' => 1]);

        $path = $this->zip($this->validFiles('tema-uji-besar', [
            'public/besar.css' => str_repeat('a', 2 * 1024 * 1024),
        ]));

        $this->assertInstallFails($path, 'melebihi batas 1 MB');
    }
}
