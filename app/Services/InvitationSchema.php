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
    ];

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
