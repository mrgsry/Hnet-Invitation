<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationMessage;
use App\Models\Template;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InvitationRenderer
{
    /**
     * Durasi throttle hitung view per sesi (menit) — docs/06 §4.
     */
    private const VIEW_THROTTLE_MINUTES = 60;

    /**
     * Batas ucapan buku tamu yang disuntikkan ke tema (ucapan terbaru dulu).
     */
    private const MESSAGE_LIMIT = 50;

    /**
     * Label tipe acara untuk meta title/description (default: Khitanan).
     */
    private const EVENT_TYPE_LABELS = [
        'pernikahan' => 'Pernikahan',
        'wedding' => 'Pernikahan',
        'aqiqah' => 'Aqiqah',
        'sunatan' => 'Sunatan',
        'khitanan' => 'Khitanan',
    ];

    /**
     * Render undangan penuh (publik/personal) menjadi view Blade tema.
     */
    public function render(Invitation $invitation, ?InvitationGuest $guest = null, bool $isPreview = false): View
    {
        $config = $this->buildConfig($invitation, $guest);
        $meta = $this->buildMeta($invitation, $config);
        $folder = $this->themeFolder($invitation);

        if (! $isPreview) {
            $this->recordView($invitation);
        }

        return view("templates.{$folder}.index", [
            'config' => $config,
            'invitation' => $invitation,
            'guest' => $guest,
            'meta' => $meta,
            'isPreview' => $isPreview,
            'noindex' => $isPreview,
        ]);
    }

    /**
     * Susun array config final `window.INVITATION`:
     * default tema ← kolom terstruktur ← data JSON customer (menang).
     *
     * Galeri/latar/musik selalu disusun renderer (URL siap pakai untuk app.js)
     * sehingga app.js asli bekerja tanpa perubahan — docs/02 §8, docs/06 §2.
     */
    public function buildConfig(Invitation $invitation, ?InvitationGuest $guest = null): array
    {
        $folder = $this->themeFolder($invitation);

        // 1. Default tema di-merge dengan data JSON customer (field hilang → aman).
        $config = $this->mergeDefaults($invitation->data ?? [], $folder);

        // 2. Kolom terstruktur menang atas default tema; data JSON menang atas kolom.
        $config = $this->applyStructuredColumns($config, $invitation);

        // 3. Galeri: tabel gallery_photos (utama) → URL storage; fallback JSON kolom
        //    `gallery` (nama file aset tema) → folder aset tema.
        $config['gallery'] = $this->buildGallery($invitation, $config['gallery'] ?? [], $folder);

        // 4. Latar: kolom `backgrounds` (2 nama file tema / path storage).
        $config['backgrounds'] = $this->buildBackgrounds($invitation, $config, $folder);

        // 5. Musik: kolom `music_path` → URL storage; fallback default tema.
        $config['music']['src'] = $invitation->music_path
            ? $this->storageUrl($invitation->music_path)
            : $this->themeAsset($config['music']['src'] ?? 'assets/audio/wadimor.mp3', $folder);

        // 6. Buku tamu & reservasi (fitur `komentar`/`reservasi`): ucapan
        //    approved terbaru + ringkasan kehadiran untuk tema. Fitur mati →
        //    tidak ada query tabel buku tamu sama sekali.
        $guestbook = ! empty($config['features']['komentar']) || ! empty($config['features']['reservasi']);
        $config['messages'] = $guestbook ? $this->buildMessages($invitation) : [];
        $config['messagesSummary'] = $guestbook
            ? $this->messageSummary($invitation)
            : ['hadir' => 0, 'tidak_hadir' => 0, 'ragu' => 0, 'total' => 0];

        // 7. Tamu personal (link /{slug}/t/{token}) → sapaan cover via cfg.guest.name.
        if ($guest) {
            $config['guest'] = ['name' => $guest->name];
        } else {
            unset($config['guest']);
        }

        return $config;
    }

    /**
     * Ringkasan kehadiran dari buku tamu (untuk badge counter tema sekaligus
     * respons JSON setelah tamu mengirim ucapan/reservasi).
     *
     * @return array{hadir: int, tidak_hadir: int, ragu: int, total: int}
     */
    public function messageSummary(Invitation $invitation): array
    {
        if (! $this->messagesAvailable()) {
            return ['hadir' => 0, 'tidak_hadir' => 0, 'ragu' => 0, 'total' => 0];
        }

        $counts = $invitation->messages()
            ->where('is_approved', true)
            ->whereNotNull('attendance')
            ->pluck('attendance')
            ->countBy();

        $summary = [
            'hadir' => (int) ($counts['hadir'] ?? 0),
            'tidak_hadir' => (int) ($counts['tidak_hadir'] ?? 0),
            'ragu' => (int) ($counts['ragu'] ?? 0),
        ];

        $summary['total'] = array_sum($summary);

        return $summary;
    }

    /**
     * Ucapan/doa tamu terbaru (approved) — kosong bila tabel belum dimigrasi.
     *
     * @return array<int, array{id: int, name: string, attendance: ?string, attendanceLabel: ?string, message: ?string, time: ?string}>
     */
    private function buildMessages(Invitation $invitation): array
    {
        if (! $this->messagesAvailable()) {
            return [];
        }

        return $invitation->messages()
            ->where('is_approved', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MESSAGE_LIMIT)
            ->get()
            ->map(fn (InvitationMessage $message): array => $message->toGuestArray())
            ->all();
    }

    /**
     * Tabel buku tamu baru ada setelah migrasi rilis — undangan lama tetap
     * tampil (buku tamu kosong) bila migrasi belum dijalankan.
     */
    private function messagesAvailable(): bool
    {
        return Schema::hasTable('invitation_messages');
    }

    /**
     * Merge data JSON customer di atas default tema (rekursif per key).
     * JSON rusak/kosong tidak pernah melempar error ke tamu — docs/02 §11.
     */
    private function mergeDefaults(array $data, string $themeFolder): array
    {
        // Default tema dev = config/templates/{folder}.php; tema hasil pasang
        // ZIP = template.json (ThemeDefaults) — docs/06 §7.
        $base = (array) config("templates.{$themeFolder}", []);

        if ($base === []) {
            $base = ThemeDefaults::for($themeFolder);
        }

        return $this->mergeRecursive($base, $data);
    }

    private function mergeRecursive(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = $this->mergeRecursive($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    private function themeFolder(Invitation $invitation): string
    {
        $template = $invitation->template;

        return $template->folder_path ?? $template->slug ?? 'khitan-classic';
    }

    /**
     * Isi config dari kolom terstruktur tabel invitations — nilai kosong/null
     * di-skip sehingga default tema / data JSON tetap berlaku.
     */
    private function applyStructuredColumns(array $config, Invitation $invitation): array
    {
        // dayLabel eksplisit dari data JSON menang atas auto-generate kolom;
        // default tema tidak boleh menang atas tanggal kolom yang nyata.
        $jsonDayLabel = data_get($invitation->data, 'event.dayLabel');

        if (filled($invitation->child_name)) {
            $config['child']['name'] = $invitation->child_name;
        }
        if (filled($invitation->child_nickname)) {
            $config['child']['nickname'] = $invitation->child_nickname;
        }

        if ($invitation->event_date) {
            $config['event']['dateISO'] = $invitation->event_date
                ->copy()
                ->setTimezone(config('app.timezone', 'Asia/Jakarta'))
                ->format('Y-m-d\TH:i:sP');
            // dayLabel otomatis dari tanggal (format id-ID) bila data JSON tak menyetel.
            $config['event']['dayLabel'] = $jsonDayLabel
                ?? $invitation->event_date->translatedFormat('l, d F Y');
        }
        if (filled($invitation->address)) {
            $config['event']['address'] = $invitation->address;
        }

        if (filled($invitation->quote)) {
            $config['quote'] = $invitation->quote;
        }

        if (is_array($invitation->agenda) && $invitation->agenda !== []) {
            $config['event']['agenda'] = $invitation->agenda;
        }

        if (is_array($invitation->features)) {
            $config['features'] = array_replace($config['features'] ?? [], $invitation->features);
        }

        if (filled($invitation->wa_number)) {
            $config['rsvp']['waNumber'] = $invitation->wa_number;
        }
        if (filled($invitation->host_name)) {
            $config['sender']['host'] = $invitation->host_name;
        }

        return $config;
    }

    /**
     * Galeri utama: baris tabel gallery_photos (urut sort_order) memakai URL
     * storage penuh; tanpa baris → JSON kolom `gallery` (nama file aset tema).
     * Tidak ada sama sekali → photos kosong (app.js menyembunyikan section).
     */
    private function buildGallery(Invitation $invitation, array $current, string $folder): array
    {
        $paths = $invitation->photos()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('path');

        $lazy = ($current['lazy'] ?? true) !== false;

        if ($paths->isNotEmpty()) {
            return [
                // Foto = URL storage absolut — app.js (resolveSrc) tidak menempel
                // folder di depan URL absolut. Folder tetap diisi URL galeri tema
                // agar nama file tema (backgrounds, fallback) tetap dapat dirakit.
                'folder' => \Illuminate\Support\Str::finish($this->themeAsset('assets/img/gallery/', $folder), '/'),
                'photos' => $paths->map(fn (string $path): string => $this->storageUrl($path))->all(),
                'lazy' => $lazy,
            ];
        }

        $names = array_values(array_filter(
            is_array($invitation->gallery) ? $invitation->gallery : [],
            fn ($name): bool => is_string($name) && $name !== ''
        ));

        if ($names !== []) {
            return [
                // asset() menghilangkan trailing slash; app.js/penggabungan folder+file butuhnya.
                'folder' => \Illuminate\Support\Str::finish($this->themeAsset('assets/img/gallery/', $folder), '/'),
                'photos' => $names,
                'lazy' => $lazy,
            ];
        }

        return ['folder' => '', 'photos' => [], 'lazy' => $lazy];
    }

    /**
     * Latar section Salam → Detail Acara: kolom `backgrounds` berisi 2 nama file
     * aset tema ATAU 2 path storage. Array kosong eksplisit = matikan latar.
     */
    private function buildBackgrounds(Invitation $invitation, array $config, string $folder): array
    {
        if (($config['backgrounds'] ?? null) === []) {
            return ['photos' => []];
        }

        $names = array_values(array_filter(
            is_array($invitation->backgrounds) ? $invitation->backgrounds : [],
            fn ($name): bool => is_string($name) && $name !== ''
        ));

        if ($names === []) {
            return ['photos' => (array) ($config['backgrounds']['photos'] ?? [])];
        }

        $photos = array_map(function (string $name) use ($folder): string {
            // Path/URL storage (mengandung pemisah) → URL penuh; nama file polos
            // → URL aset galeri tema (absolut) agar valid dari path halaman mana pun.
            if (str_contains($name, '/') || str_contains($name, '\\')) {
                return $this->isStoragePath($name) ? $this->storageUrl($name) : $this->themeAsset($name, $folder);
            }

            return $this->themeAsset('assets/img/gallery/'.$name, $folder);
        }, $names);

        return ['photos' => $photos];
    }

    /**
     * Meta SEO/OG dinamis untuk head Blade.
     *
     * @return array{title: string, description: string, ogImage: string, ogUrl: string}
     */
    private function buildMeta(Invitation $invitation, array $config): array
    {
        $eventType = self::EVENT_TYPE_LABELS[strtolower((string) ($config['event']['type'] ?? 'khitanan'))] ?? 'Khitanan';
        $childName = (string) ($config['child']['name'] ?? $invitation->child_name);
        $dayLabel = (string) ($config['event']['dayLabel'] ?? '');

        $title = trim('Undangan '.$eventType.' — '.$childName, ' —');

        return [
            'title' => $title !== '' ? $title : 'Undangan',
            'description' => 'Undangan '.$eventType.' '.$childName
                .($dayLabel !== '' ? ' — '.$dayLabel : '')
                .'. Mohon doa restu dan kehadiran Bapak/Ibu/Saudara/i.',
            'ogImage' => $this->themeAsset('assets/img/cover-link-og.jpg', $this->themeFolder($invitation)),
            'ogUrl' => route('invitation.show', ['slug' => $invitation->slug]),
        ];
    }

    /**
     * Cari undangan demo (published) milik sebuah template untuk preview
     * katalog — demo prioritas ditandai is_portfolio, docs/05 §4.
     */
    public function demoFor(Template $template): ?Invitation
    {
        return Invitation::query()
            ->where('template_id', $template->getKey())
            ->where('status', 'published')
            ->orderByDesc('is_portfolio')
            ->orderBy('id')
            ->first();
    }

    /**
     * Hitung view: hanya published asli, throttle per sesi 60 menit — docs/06 §4.
     */
    private function recordView(Invitation $invitation): void
    {
        if ($invitation->status !== 'published') {
            return;
        }

        $key = "viewed_invitation_{$invitation->id}";
        $session = session();

        if ((int) $session->get($key, 0) > now()->timestamp) {
            return;
        }

        $session->put($key, now()->addMinutes(self::VIEW_THROTTLE_MINUTES)->timestamp);
        Invitation::withoutTimestamps(
            fn () => Invitation::whereKey($invitation->getKey())->increment('view_count')
        );
    }

    /**
     * Path relatif aset tema → URL absolut (menghormati base APP_URL).
     * URL penuh / path absolut dikembalikan apa adanya.
     */
    private function themeAsset(string $path, string $folder): string
    {
        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
            return $path;
        }

        return asset("templates/{$folder}/".ltrim($path, '/'));
    }

    private function storageUrl(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Bedakan path storage (invitations/…) dengan nama/relatif aset tema.
     */
    private function isStoragePath(string $path): bool
    {
        return str_starts_with($path, 'invitations/');
    }
}
