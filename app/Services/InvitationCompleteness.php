<?php

namespace App\Services;

use App\Models\Invitation;

/**
 * Kelengkapan undangan untuk progres dashboard & checklist publish (docs/07 §1, §4):
 * bobot field wajib + ≥1 foto galeri (bila fiturnya aktif). Server = sumber kebenaran.
 */
class InvitationCompleteness
{
    /**
     * @return array<int, array{label: string, done: bool}>
     */
    public function checklist(Invitation $invitation): array
    {
        $features = $invitation->features ?? [];

        $items = [
            ['label' => 'Nama anak terisi', 'done' => filled($invitation->child_name)],
            ['label' => 'Tanggal & jam acara terisi', 'done' => $invitation->event_date !== null],
            ['label' => 'Alamat acara terisi', 'done' => filled($invitation->address)],
            ['label' => 'Link Google Maps terisi', 'done' => filled(data_get($invitation->data, 'event.mapsUrl'))],
            ['label' => 'Nama keluarga pengirim terisi', 'done' => filled($invitation->host_name)],
        ];

        if (($features['rsvp'] ?? false) === true) {
            $items[] = ['label' => 'Nomor WA RSVP valid (62…)', 'done' => self::isWaValid($invitation->wa_number)];
        }

        if (($features['gallery'] ?? false) === true) {
            $items[] = ['label' => 'Minimal 1 foto galeri', 'done' => $invitation->photos()->exists()];
        }

        return $items;
    }

    public function isComplete(Invitation $invitation): bool
    {
        return collect($this->checklist($invitation))->every(fn (array $item): bool => $item['done']);
    }

    /**
     * Progres 0–100 untuk bar emerald kartu dashboard (docs/07 §1).
     */
    public function percent(Invitation $invitation): int
    {
        $items = $this->checklist($invitation);

        if ($items === []) {
            return 0;
        }

        $done = collect($items)->filter(fn (array $item): bool => $item['done'])->count();

        return (int) round($done / count($items) * 100);
    }

    /**
     * Normalisasi & validasi nomor WA Indonesia: 08…/62…/8… → 62…
     * Valid: 9–15 digit setelah normalisasi.
     */
    public static function isWaValid(?string $number): bool
    {
        return self::normalizeWa($number) !== null;
    }

    public static function normalizeWa(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        if ($digits === null || $digits === '') {
            return null;
        }

        $digits = preg_replace('/^0/', '62', $digits);
        $digits = preg_replace('/^62(?=62)/', '', (string) $digits);

        $digits = str_starts_with((string) $digits, '62') ? $digits : '62'.$digits;

        $length = strlen((string) $digits);

        return ($length >= 9 && $length <= 15) ? $digits : null;
    }
}
