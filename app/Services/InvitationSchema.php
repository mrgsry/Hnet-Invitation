<?php

namespace App\Services;

use App\Models\Template;
use Illuminate\Support\Str;

/**
 * Utilitas settings_schema undangan: normalisasi bentuk schema
 * (list grup — seed G1 — maupun {"groups": [...]}, docs/02 §9) dan
 * pemetaan key editor → kolom tabel invitations.
 */
class InvitationSchema
{
    /**
     * Key schema yang tersimpan di kolom terstruktur; sisanya masuk JSON `data`.
     * Renderer (InvitationRenderer::applyStructuredColumns) membaca kolom ini.
     */
    public const COLUMN_KEYS = [
        'child.name' => 'child_name',
        'child.nickname' => 'child_nickname',
        'event.dateISO' => 'event_date',
        'event.address' => 'address',
        'quote' => 'quote',
        'rsvp.waNumber' => 'wa_number',
        'sender.host' => 'host_name',
    ];

    /**
     * Flag fitur (docs/02 §8) — dirender khusus oleh editor.
     */
    public const FEATURE_KEYS = [
        'countdown' => 'Countdown',
        'music' => 'Musik Latar',
        'amplop' => 'Amplop Digital',
        'rsvp' => 'Tombol RSVP',
        'gallery' => 'Galeri Foto',
        'coverLock' => 'Cover Terkunci',
        'autoScroll' => 'Gulir Otomatis',
        'komentar' => 'Buku Tamu (Ucapan)',
        'reservasi' => 'Reservasi Kehadiran',
    ];

    /**
     * Contoh isi per key editor — placeholder agar customer tahu apa yang
     * harus diisi (docs/04 editor). Contoh mengikuti data demo undangan.
     */
    private const PLACEHOLDERS = [
        'child.name' => 'Contoh: Rafa Aditya Pratama',
        'child.nickname' => 'Contoh: Rafa',
        'parents.father' => 'Contoh: Bpk. Hendra Pratama',
        'parents.mother' => 'Contoh: Ibu Sari Wulandari',
        'event.dayLabel' => 'Contoh: Ahad, 12 Juli 2026',
        'event.timeLabel' => 'Contoh: 07.00 WIB — 10.00 WIB',
        'event.address' => 'Contoh: Kediaman Keluarga, Jl. Melati No. 12, Bogor',
        'event.addressDetail' => 'Contoh: Halaman rumah, tenda hijau di samping masjid',
        'event.mapsUrl' => 'Tempel tautan Google Maps lokasi acara',
        'event.dressCode' => 'Contoh: Bebas rapi — aksen hijau/putih',
        'quote' => 'Tulis doa atau kutipan singkat untuk tamu…',
        'rsvp.waNumber' => 'Contoh: 6281234567890',
        'sender.host' => 'Contoh: Keluarga Besar Hendra Pratama',
    ];

    /**
     * Placeholder field editor: `placeholder` eksplisit di schema menang,
     * lalu contoh bawaan per key, lalu contoh generik untuk tipe URL.
     * Null berarti tanpa placeholder (date/select/switch/tak dikenal).
     */
    public static function placeholderFor(array $field): ?string
    {
        if (filled($field['placeholder'] ?? null)) {
            return (string) $field['placeholder'];
        }

        $key = (string) ($field['key'] ?? '');

        if (array_key_exists($key, self::PLACEHOLDERS)) {
            return self::PLACEHOLDERS[$key];
        }

        return ($field['type'] ?? 'text') === 'url' ? 'https://…' : null;
    }

    /**
     * Daftar grup field schema milik sebuah template (normal, list).
     */
    public static function groups(Template $template): array
    {
        $schema = $template->settings_schema ?? [];

        $groups = $schema['groups'] ?? (array_is_list($schema) ? $schema : []);

        return collect($groups)
            ->filter(fn ($group): bool => is_array($group) && filled($group['fields'] ?? null))
            ->map(fn (array $group): array => [
                // Seed G1 memakai key "group" untuk id grup — terima keduanya.
                'id' => (string) ($group['id'] ?? $group['group'] ?? Str::uuid()->toString()),
                'label' => (string) ($group['label'] ?? 'Data'),
                'fields' => array_values(array_filter($group['fields'], fn ($field): bool => is_array($field))),
            ])
            ->all();
    }

    /**
     * Tipe input schema untuk sebuah key ('text', 'date', 'datetime-local', …).
     */
    public static function fieldType(Template $template, string $key): ?string
    {
        foreach (self::groups($template) as $group) {
            foreach ($group['fields'] as $field) {
                if (($field['key'] ?? null) === $key) {
                    return (string) ($field['type'] ?? 'text');
                }
            }
        }

        return null;
    }

    /**
     * Nilai awal sebuah key untuk form: kolom terstruktur lebih dulu,
     * lalu JSON `data` — sama seperti urutan prioritas renderer.
     * Format nilai mengikuti tipe input schema (date → Y-m-d, dst).
     */
    public static function valueOf(Template $template, \App\Models\Invitation $invitation, string $key): mixed
    {
        if ($key === 'event.dateISO') {
            $format = self::fieldType($template, $key) === 'datetime-local'
                ? 'Y-m-d\TH:i'
                : 'Y-m-d';

            return $invitation->event_date?->format($format);
        }

        if (in_array($key, ['event.agenda', 'agenda'], true)) {
            return $invitation->agenda ?? [];
        }

        $column = self::COLUMN_KEYS[$key] ?? null;

        if ($column !== null && filled($invitation->{$column})) {
            return $invitation->{$column};
        }

        return data_get($invitation->data ?? [], $key, '');
    }
}
