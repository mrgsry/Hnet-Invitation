<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Services\InvitationCompleteness;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manajemen tamu & broadcast WA (docs/07 §5): port generate.html ke server.
 * Import CSV memakai fgetcsv() bawaan PHP (ringan, tanpa dependensi berat);
 * baris tak valid dilaporkan, bukan gagal total.
 */
class GuestController extends Controller
{
    private const MAX_CSV_KB = 500;

    public function index(Request $request, Invitation $invitation): View
    {
        $this->authorizeOwner($request, $invitation);

        $guests = $invitation->guests()->orderBy('name')->orderBy('id')->get();

        return view('customer.invitations.guests', [
            'invitation' => $invitation,
            'guests' => $guests,
            'importReport' => $request->session()->get('import_report'),
        ]);
    }

    public function store(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'wa_number' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama tamu wajib diisi.',
            'name.max' => 'Nama tamu maksimal 60 karakter.',
        ]);

        $wa = InvitationCompleteness::normalizeWa($validated['wa_number'] ?? null);

        if ($validated['wa_number'] !== null && filled($validated['wa_number']) && $wa === null) {
            return back()->withErrors('Nomor WA tidak valid — gunakan format 08… atau 62… (9–15 digit).')->withInput();
        }

        $invitation->guests()->create([
            'name' => $validated['name'],
            'wa_number' => $wa,
            'token' => Str::uuid()->toString(),
        ]);

        return back()->with('status', 'Tamu ditambahkan: '.$validated['name']);
    }

    /**
     * Import CSV (≤500 KB): kolom fleksibel "Nama" saja atau "Nama, WA";
     * pemisah koma/titik-koma/tab; normalisasi 08…→62…; ringkasan per baris.
     */
    public function import(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $request->validate([
            'csv' => ['required', 'file', 'max:'.self::MAX_CSV_KB, 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel'],
        ], [
            'csv.max' => 'Ukuran file CSV maksimal 500 KB.',
            'csv.mimetypes' => 'File harus berformat CSV teks biasa.',
        ]);

        $added = 0;
        $skipped = [];

        $handle = fopen($request->file('csv')->getRealPath(), 'rb');

        if ($handle === false) {
            return back()->withErrors('File CSV tidak bisa dibaca.');
        }

        $rowNumber = 0;

        try {
            while (($row = fgetcsv($handle, 0, $this->detectDelimiter($handle))) !== false) {
                $rowNumber++;

                $name = trim((string) ($row[0] ?? ''));
                $wa = trim((string) ($row[1] ?? ''));

                // Lewati baris header umum ("Nama" / "Nama,WA").
                if ($rowNumber === 1 && strcasecmp($name, 'nama') === 0) {
                    continue;
                }

                if ($name === '') {
                    $skipped[] = "baris {$rowNumber}: nama kosong";

                    continue;
                }

                if (Str::length($name) > 60) {
                    $skipped[] = "baris {$rowNumber}: nama terlalu panjang (maks 60)";

                    continue;
                }

                if ($invitation->guests()->where('name', $name)->exists()) {
                    $skipped[] = "baris {$rowNumber}: duplikat ({$name})";

                    continue;
                }

                $normalized = $wa !== '' ? InvitationCompleteness::normalizeWa($wa) : null;

                if ($wa !== '' && $normalized === null) {
                    $skipped[] = "baris {$rowNumber}: nomor WA tidak valid ({$name})";

                    continue;
                }

                $invitation->guests()->create([
                    'name' => $name,
                    'wa_number' => $normalized,
                    'token' => Str::uuid()->toString(),
                ]);

                $added++;
            }
        } finally {
            fclose($handle);
        }

        return redirect()
            ->route('customer.guest.index', $invitation)
            ->with('import_report', [
                'added' => $added,
                'skipped' => $skipped,
            ]);
    }

    /**
     * Reset token: link lama tamu mati, token baru Str::uuid().
     */
    public function regenerateToken(Request $request, Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);
        abort_unless($guest->invitation_id === $invitation->getKey(), 404);

        $guest->forceFill(['token' => Str::uuid()->toString()])->save();

        return back()->with('status', "Token tamu {$guest->name} di-reset — link lama sudah tidak berlaku.");
    }

    public function destroy(Request $request, Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);
        abort_unless($guest->invitation_id === $invitation->getKey(), 404);

        $guest->delete();

        return back()->with('status', "Tamu {$guest->name} dihapus.");
    }

    /**
     * Tandai terkirim massal (array id) — dipakai tombol broadcast & checkbox.
     */
    public function markSent(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'unmark' => ['nullable', 'boolean'],
        ]);

        $query = $invitation->guests()->whereIn('id', $validated['ids']);

        if ((bool) ($validated['unmark'] ?? false)) {
            $query->update(['is_sent' => false, 'sent_at' => null]);

            return back()->with('status', 'Status terkirim dibatalkan.');
        }

        $query->update(['is_sent' => true, 'sent_at' => now()]);

        return back()->with('status', 'Tamu ditandai terkirim.');
    }

    /**
     * Ekspor CSV (nama, WA, link, status kirim) — stream tanpa buffer besar.
     */
    public function export(Request $request, Invitation $invitation): StreamedResponse
    {
        $this->authorizeOwner($request, $invitation);

        $filename = 'tamu-'.$invitation->slug.'.csv';

        return response()->streamDownload(function () use ($invitation): void {
            $out = fopen('php://output', 'wb');

            fputcsv($out, ['Nama', 'WA', 'Link', 'Status']);

            $invitation->guests()->orderBy('name')->orderBy('id')->chunk(100, function ($guests) use ($out, $invitation): void {
                foreach ($guests as $guest) {
                    fputcsv($out, [
                        $guest->name,
                        $guest->wa_number ?? '',
                        route('invitation.guest', ['slug' => $invitation->slug, 'token' => $guest->token]),
                        $guest->is_sent ? 'Terkirim' : 'Belum',
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Deteksi pemisah kolom CSV: koma, titik-koma, atau tab (docs/07 §5).
     */
    private function detectDelimiter($handle): string
    {
        $position = ftell($handle);
        $line = (string) fgets($handle) ?: '';
        fseek($handle, $position !== false ? $position : 0);

        $counts = [
            ';' => substr_count($line, ';'),
            "\t" => substr_count($line, "\t"),
            ',' => substr_count($line, ','),
        ];

        arsort($counts);

        return (string) array_key_first($counts);
    }

    private function authorizeOwner(Request $request, Invitation $invitation): void
    {
        abort_unless($invitation->user_id === $request->user()?->getKey(), 404);
    }
}
