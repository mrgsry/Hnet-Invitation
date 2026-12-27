<?php

namespace Tests\Feature;

use App\Services\ThemeDefaults;
use App\Services\ThemeZipInstaller;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * Starter kit dokumentasi (docs/tema-zip/starter) wajib lolos ThemeZipInstaller
 * — menjaga panduan tetap sinkron dengan kontrak ZIP. Folder tema nyata dibuat
 * di resources/views dan public/templates, jadi selalu dibersihkan di tearDown.
 */
class ThemeZipStarterTest extends TestCase
{
    private string $folder = 'contoh-khitan';

    private ?string $zip = null;

    protected function tearDown(): void
    {
        File::deleteDirectory(resource_path("views/templates/{$this->folder}"));
        File::deleteDirectory(public_path("templates/{$this->folder}"));
        File::deleteDirectory(storage_path("app/theme-backup/{$this->folder}"));
        ThemeDefaults::forget($this->folder);

        if ($this->zip !== null) {
            @unlink($this->zip);
        }

        parent::tearDown();
    }

    /**
     * Kemas isi docs/tema-zip/starter ke ZIP dengan manifest di root arsip.
     */
    private function starterZip(): string
    {
        $source = base_path('docs/tema-zip/starter');
        $path = storage_path('framework/testing/starter-'.uniqid('', true).'.zip');
        File::ensureDirectoryExists(dirname($path));
        @unlink($path);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        foreach (File::allFiles($source) as $file) {
            $zip->addFile(
                $file->getRealPath(),
                str_replace('\\', '/', $file->getRelativePathname())
            );
        }

        $zip->close();

        return $path;
    }

    public function test_starter_kit_lolos_installer_zip(): void
    {
        $this->zip = $this->starterZip();

        $result = app(ThemeZipInstaller::class)->install($this->zip);

        $this->assertSame('install', $result['mode']);
        $this->assertSame($this->folder, $result['folder']);
        $this->assertSame('1.0.0', $result['version']);

        $this->assertFileExists(resource_path("views/templates/{$this->folder}/index.blade.php"));
        $this->assertFileExists(resource_path("views/templates/{$this->folder}/template.json"));
        $this->assertFileExists(resource_path("views/templates/{$this->folder}/partials/cover.blade.php"));
        $this->assertFileExists(public_path("templates/{$this->folder}/css/style.css"));
        $this->assertFileExists(public_path("templates/{$this->folder}/js/app.js"));

        // Default window.INVITATION tema ZIP dibaca dari manifest (ThemeDefaults).
        $this->assertSame('Rafa Aditya Pratama', ThemeDefaults::for($this->folder)['child']['name'] ?? null);
    }
}
