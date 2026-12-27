<?php

namespace App\Services;

use App\Models\Invitation;

/**
 * Menyimpan hasil editor undangan (admin/assisted/customer Fase 5):
 * key schema → kolom terstruktur, sisanya merge ke JSON `data`.
 * Prioritas identik renderer (kolom menang atas default, data JSON menang atas kolom).
 */
class InvitationDataWriter
{
    public function write(Invitation $invitation, array $fields, ?array $features, ?array $agenda): void
    {
        $data = $invitation->data ?? [];

        foreach ($fields as $key => $value) {
            $column = InvitationSchema::COLUMN_KEYS[$key] ?? null;

            if ($column !== null) {
                // Input date picker hanya memuat Y-m-d — pertahankan jam acara yang
                // sudah tersimpan agar countdown/tombol kalender tetap tepat waktu
                // (undangan tanpa jam tersimpan → 00:00).
                if ($key === 'event.dateISO' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value)) {
                    $value = ((string) $value).' '.($invitation->event_date?->format('H:i:s') ?? '00:00:00');
                }

                $invitation->{$column} = blank($value) ? null : $value;

                continue;
            }

            data_set($data, $key, blank($value) ? null : $value);
        }

        // Flag fitur (switch) — boolean eksplisit agar tidak menggantung.
        if ($features !== null) {
            $invitation->features = collect($features)->map(fn ($value): bool => (bool) $value)->all();
        }

        // Susunan acara (repeatable) — buang baris kosong, simpan sebagai list.
        if ($agenda !== null) {
            $invitation->agenda = collect($agenda)
                ->filter(fn (array $item): bool => filled($item['time'] ?? null) || filled($item['title'] ?? null))
                ->map(fn (array $item): array => [
                    'time' => (string) ($item['time'] ?? ''),
                    'title' => (string) ($item['title'] ?? ''),
                ])
                ->values()
                ->all();
        }

        $invitation->data = $data;
        $invitation->save();
    }
}
