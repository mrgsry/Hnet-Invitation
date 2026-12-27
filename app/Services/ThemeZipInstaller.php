<?php

namespace App\Services;

use App\Rules\ValidSettingsSchema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Pemasang tema undangan dari arsip ZIP (docs/04 §3, docs/06 §7).
 *
 * Kontrak ZIP: template.json (manifest) + views/*.blade.php + public/ (aset).
 * Dua mode: pasang (folder baru) dan update (folder sama + versi manifest
 * lebih baru). Seluruh validasi berjalan di staging SEBELUM folder aplikasi
 * disentuh; update mem-backup versi lama ke storage/app/theme-backup/{folder}
 * untuk rollback bila penyalinan gagal di tengah jalan.
 */
class ThemeZipInstaller
{
    /** Ekstensi aset statis yang boleh menyertai theme di public/. */
    private const PUBLIC_EXTENSIONS = [
        'css', 'js', 'mjs', 'json', 'txt', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico',
        'woff', 'woff2', 'ttf', 'otf', 'eot', 'mp3', 'ogg', 'wav', 'm4a', 'mp4', 'webm',
    ];

    /** Token Blade/PHP terlarang di views/ (eksekusi kode / injeksi mentah). */
    private const FORBIDDEN_BLADE_TOKENS = ['@php', '{!!', '<?php', '<?='];

    /**
     * Pasang atau update tema dari file ZIP.
     *
     * @return array{mode: string, folder: string, name: string, version: string, previous_version: ?string, description: ?string, settings_schema: ?array}
     *
     * @throws ValidationException (error key `theme_zip`)
     */
    public function install(string $zipPath): array
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            $this->fail('File bukan arsip ZIP yang valid.');
        }

        $staging = storage_path('app/theme-install/'.Str::random(20));

        try {
            $this->extractSafely($zip, $staging);
            $zip->close();

            $root = $this->normalizeRoot($staging);
            $manifest = $this->readManifest($root);

            $folder = $manifest['folder'];
            $this->assertValidFolderName($folder);
            $this->assertNotProtected($folder);

            $viewsDir = resource_path("views/templates/{$folder}");
            $publicDir = public_path("templates/{$folder}");
            $mode = 'install';
            $previousVersion = null;

            if (is_dir($viewsDir)) {
                $current = $this->installedManifest($folder);

                if ($current === null) {
                    $this->fail("Folder tema \"{$folder}\" dipasang manual (git/deploy) — perbarui lewat kode, bukan ZIP.");
                }

                if (version_compare($manifest['version'], (string) ($current['version'] ?? '0'), '<=')) {
                    $this->fail("Versi ZIP ({$manifest['version']}) harus lebih baru dari versi terpasang (".($current['version'] ?? '?').').');
                }

                $mode = 'update';
                $previousVersion = (string) ($current['version'] ?? '?');
            } elseif (is_dir($publicDir)) {
                $this->fail("Folder aset public/templates/{$folder} sudah ada tanpa tema di views — bereskan manual dulu.");
            }

            $this->validateThemeStructure($root);
            $this->commit($root, $folder, $mode);

            return [
                'mode' => $mode,
                'folder' => $folder,
                'name' => $manifest['name'],
                'version' => $manifest['version'],
                'previous_version' => $previousVersion,
                'description' => $manifest['description'],
                'settings_schema' => $manifest['settings_schema'],
            ];
        } finally {
            File::deleteDirectory($staging);
        }
    }

    /**
     * Hapus tema hasil pasang ZIP (view + aset + backup). Pemanggil wajib
     * memastikan tidak ada baris Template yang memakai folder ini.
     *
     * @throws ValidationException
     */
    public function uninstall(string $folder): void
    {
        $this->assertValidFolderName($folder);
        $this->assertNotProtected($folder);

        $viewsDir = resource_path("views/templates/{$folder}");

        if (! is_dir($viewsDir)) {
            $this->fail("Folder tema \"{$folder}\" tidak ditemukan.");
        }

        if (! is_file($viewsDir.'/template.json')) {
            $this->fail("Folder tema \"{$folder}\" bukan tema hasil pasang ZIP — hapus lewat kode/deploy.");
        }

        File::deleteDirectory($viewsDir);
        File::deleteDirectory(public_path("templates/{$folder}"));
        File::deleteDirectory($this->backupDir($folder));

        ThemeDefaults::forget($folder);
        Artisan::call('view:clear');
    }

    /**
     * Daftar folder tema yang terpasang lewat ZIP (punya template.json).
     *
     * @return array<string, array{name: string, version: string}>
     */
    public function installed(): array
    {
        $path = resource_path('views/templates');

        if (! is_dir($path)) {
            return [];
        }

        $result = [];

        foreach (File::directories($path) as $dir) {
            $manifest = json_decode((string) @file_get_contents($dir.'/template.json'), true);

            if (is_array($manifest)) {
                $result[basename($dir)] = [
                    'name' => (string) ($manifest['name'] ?? basename($dir)),
                    'version' => (string) ($manifest['version'] ?? '?'),
                ];
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * Ekstrak per-entri ke staging sambil menegakkan kuota arsip dan aturan
     * nama aman (anti zip-slip, anti file tersembunyi, anti symlink).
     */
    private function extractSafely(ZipArchive $zip, string $staging): void
    {
        $maxFiles = (int) config('platform.theme_zip.max_files', 500);
        $maxMb = (int) config('platform.theme_zip.max_uncompressed_mb', 40);
        $maxBytes = $maxMb * 1024 * 1024;

        if ($zip->numFiles > $maxFiles) {
            $this->fail("Arsip berisi {$zip->numFiles} file — melebihi batas {$maxFiles} file.");
        }

        File::ensureDirectoryExists($staging);
        $total = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            $this->assertSafeEntryName($name);

            if ($this->isSymlink($zip, $i)) {
                $this->fail("Arsip memuat symlink ({$name}) — tidak diizinkan.");
            }

            $normalized = str_replace('\\', '/', $name);
            $target = $staging.'/'.$normalized;

            if (str_ends_with($normalized, '/')) {
                File::ensureDirectoryExists(rtrim($target, '/'));

                continue;
            }

            $stream = $zip->getStream($name);

            if ($stream === false) {
                $this->fail("Gagal membaca entri arsip: {$name}.");
            }

            File::ensureDirectoryExists(dirname($target));
            $out = fopen($target, 'wb');
            $written = stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);

            $total += (int) $written;

            if ($total > $maxBytes) {
                $this->fail("Isi arsip melebihi batas {$maxMb} MB setelah diekstrak.");
            }
        }
    }

    private function assertSafeEntryName(string $name): void
    {
        $normalized = str_replace('\\', '/', $name);

        if ($normalized === ''
            || str_starts_with($normalized, '/')
            || str_contains($normalized, ':')
            || preg_match('/[\x00-\x1F\x7F]/', $normalized)) {
            $this->fail("Nama entri arsip tidak aman: {$name}");
        }

        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '..') {
                $this->fail("Arsip memuat path traversal (../): {$name}");
            }
        }

        $base = strtolower(basename(rtrim($normalized, '/')));

        if (str_starts_with($base, '.') || $base === 'web.config') {
            $this->fail("Arsip memuat file tersembunyi/terlarang: {$name}");
        }
    }

    private function isSymlink(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attr = 0;

        if (! $zip->getExternalAttributesIndex($index, $opsys, $attr)) {
            return false;
        }

        // UNIX (3): mode file di 16 bit atas — 0xA000 berarti symlink.
        return $opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0xF000) === 0xA000);
    }

    /**
     * Bila seluruh isi ZIP dibungkus satu folder induk, naik satu level
     * (paketan zip umum) — selain itu root = staging.
     */
    private function normalizeRoot(string $staging): string
    {
        if (is_file($staging.'/template.json')) {
            return $staging;
        }

        $entries = array_values(array_diff(scandir($staging) ?: [], ['.', '..']));

        if (count($entries) === 1 && is_dir($staging.'/'.$entries[0])
            && is_file($staging.'/'.$entries[0].'/template.json')) {
            return $staging.'/'.$entries[0];
        }

        $this->fail('template.json tidak ditemukan di root arsip.');
    }

    /**
     * Baca + validasi manifest template.json.
     *
     * @return array{folder: string, name: string, version: string, description: ?string, defaults: array, settings_schema: ?array}
     */
    private function readManifest(string $root): array
    {
        $file = $root.'/template.json';

        if (! is_file($file)) {
            $this->fail('template.json tidak ditemukan di arsip.');
        }

        if (filesize($file) > 262144) {
            $this->fail('template.json terlalu besar (maks 256 KB).');
        }

        $raw = json_decode((string) file_get_contents($file), true);

        if (! is_array($raw)) {
            $this->fail('template.json bukan JSON yang valid.');
        }

        $folder = strtolower(trim((string) ($raw['folder'] ?? '')));

        if (! preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', $folder)) {
            $this->fail('Manifest "folder" wajib huruf kecil/angka/tanda-hubung (2–40 karakter), mis. pastel-minimal.');
        }

        $name = trim((string) ($raw['name'] ?? ''));

        if ($name === '' || mb_strlen($name) > 120) {
            $this->fail('Manifest "name" wajib diisi (maks 120 karakter).');
        }

        $version = trim((string) ($raw['version'] ?? ''));

        if (! preg_match('/^\d+(\.\d+){1,3}$/', $version)) {
            $this->fail('Manifest "version" wajib berformat angka, mis. 1.0.0.');
        }

        $description = is_string($raw['description'] ?? null) ? trim((string) $raw['description']) : null;

        if ($description !== null && mb_strlen($description) > 2000) {
            $this->fail('Manifest "description" melebihi 2000 karakter.');
        }

        $defaults = $raw['defaults'] ?? [];

        if (! is_array($defaults)) {
            $this->fail('Manifest "defaults" harus berupa objek JSON.');
        }

        $schema = $raw['settings_schema'] ?? null;

        if ($schema !== null) {
            $validator = Validator::make(
                ['settings_schema' => $schema],
                ['settings_schema' => ['nullable', new ValidSettingsSchema]]
            );

            if ($validator->fails()) {
                $this->fail('settings_schema manifest tidak valid: '.$validator->errors()->first('settings_schema'));
            }
        }

        return [
            'folder' => $folder,
            'name' => $name,
            'version' => $version,
            'description' => $description === '' ? null : $description,
            'defaults' => $defaults,
            'settings_schema' => is_array($schema) ? $schema : null,
        ];
    }

    /**
     * Validasi isi tema di staging: hanya entri dikenal di root, views/
     * hanya *.blade.php tanpa token terlarang, public/ hanya aset statis.
     */
    private function validateThemeStructure(string $root): void
    {
        $allowedTop = ['template.json', 'views', 'public', 'readme.md', 'readme.txt'];

        foreach (array_diff(scandir($root) ?: [], ['.', '..']) as $entry) {
            if (! in_array(strtolower($entry), $allowedTop, true)) {
                $this->fail("Entri tidak dikenal di root arsip: {$entry} (hanya template.json, views/, public/, README.md).");
            }
        }

        $viewsDir = $root.'/views';

        if (! is_file($viewsDir.'/index.blade.php')) {
            $this->fail('views/index.blade.php wajib ada di dalam arsip tema.');
        }

        foreach (File::allFiles($viewsDir) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            if (! str_ends_with(strtolower($relative), '.blade.php')) {
                $this->fail("views/ hanya boleh berisi *.blade.php — ditemukan: {$relative}");
            }

            $content = (string) file_get_contents($file->getRealPath());

            foreach (self::FORBIDDEN_BLADE_TOKENS as $token) {
                if (stripos($content, $token) !== false) {
                    $this->fail("views/{$relative} memuat \"{$token}\" — dilarang di tema ZIP (eksekusi kode/injeksi).");
                }
            }
        }

        $publicDir = $root.'/public';

        if (is_dir($publicDir)) {
            foreach (File::allFiles($publicDir) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                $ext = strtolower($file->getExtension());

                if (! in_array($ext, self::PUBLIC_EXTENSIONS, true)) {
                    $this->fail("public/{$relative} bertipe .{$ext} — hanya aset statis yang diizinkan.");
                }
            }
        }
    }

    /**
     * Pindahkan hasil staging ke folder aplikasi. Mode update mem-backup
     * versi lama dulu; kegagalan di tengah men-restore backup (rollback).
     */
    private function commit(string $root, string $folder, string $mode): void
    {
        $viewsTarget = resource_path("views/templates/{$folder}");
        $publicTarget = public_path("templates/{$folder}");
        $hasPublic = is_dir($root.'/public');
        $backup = $this->backupDir($folder);

        if ($mode === 'update') {
            File::deleteDirectory($backup);
            $this->moveDir($viewsTarget, $backup.'/views');

            if (is_dir($publicTarget)) {
                $this->moveDir($publicTarget, $backup.'/public');
            }
        }

        try {
            $this->moveDir($root.'/views', $viewsTarget);

            if ($hasPublic) {
                $this->moveDir($root.'/public', $publicTarget);
            }
        } catch (\Throwable $e) {
            File::deleteDirectory($viewsTarget);

            if ($hasPublic) {
                File::deleteDirectory($publicTarget);
            }

            if ($mode === 'update') {
                if (is_dir($backup.'/views')) {
                    $this->moveDir($backup.'/views', $viewsTarget);
                }

                if (is_dir($backup.'/public')) {
                    $this->moveDir($backup.'/public', $publicTarget);
                }
            }

            report($e);
            $this->fail('Gagal menyalin tema ke folder aplikasi — perubahan dibatalkan.');
        }

        // Manifest ikut disimpan di folder tema: sumber default JSON + versi terpasang.
        copy($root.'/template.json', $viewsTarget.'/template.json');

        ThemeDefaults::forget($folder);
        Artisan::call('view:clear');
    }

    private function moveDir(string $from, string $to): void
    {
        File::ensureDirectoryExists(dirname($to));

        if (@rename($from, $to)) {
            return;
        }

        File::copyDirectory($from, $to);
        File::deleteDirectory($from);
    }

    private function backupDir(string $folder): string
    {
        return storage_path("app/theme-backup/{$folder}");
    }

    /**
     * Manifest tema ZIP terpasang (di dalam folder tema); null = folder
     * tidak punya template.json → tema dev/git, bukan milik fitur ZIP.
     */
    private function installedManifest(string $folder): ?array
    {
        $file = resource_path("views/templates/{$folder}/template.json");

        if (! is_file($file)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($file), true);

        return is_array($manifest) ? $manifest : [];
    }

    private function assertValidFolderName(string $folder): void
    {
        if (! preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', $folder)) {
            $this->fail('Nama folder tema hanya boleh huruf kecil, angka, dan tanda hubung (2–40 karakter).');
        }
    }

    private function assertNotProtected(string $folder): void
    {
        if (in_array($folder, (array) config('platform.theme_zip.protected_folders', []), true)) {
            $this->fail("Folder tema \"{$folder}\" dilindungi (bawaan sistem) — tidak bisa dipasang/dihapus lewat ZIP.");
        }
    }

    /** Lempar error validasi dengan key `theme_zip` (ditampilkan di form admin). */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['theme_zip' => $message]);
    }
}
