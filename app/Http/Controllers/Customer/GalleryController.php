<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GalleryPhoto;
use App\Models\Invitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Galeri & musik (docs/07 §3): upload multi ≤20 foto total (2 MB/foto,
 * jpg/png/webp), urutkan geser kiri/kanan, pilih 2 latar, musik mp3 ≤8 MB.
 * Files disimpan disk public: invitations/{id}/gallery & /audio.
 */
class GalleryController extends Controller
{
    private const MAX_PHOTOS = 20;

    private const MAX_PHOTO_KB = 2048;

    private const MAX_AUDIO_KB = 8192;

    public function index(Request $request, Invitation $invitation): View
    {
        $this->authorizeOwner($request, $invitation);

        $photos = $invitation->photos()->orderBy('sort_order')->orderBy('id')->get();

        return view('customer.invitations.gallery', [
            'invitation' => $invitation,
            'photos' => $photos,
            'maxPhotos' => self::MAX_PHOTOS,
            'backgroundPaths' => (array) ($invitation->backgrounds ?? []),
        ]);
    }

    public function store(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $existing = $invitation->photos()->count();
        $slot = self::MAX_PHOTOS - $existing;

        if ($slot < 1) {
            return back()->withErrors('Kuota foto penuh (20/20) — hapus salah satu foto untuk mengunggah yang baru.');
        }

        $request->validate([
            'photos' => ['required', 'array', 'max:'.$slot],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
        ], [
            'photos.max' => "Kuota tersisa {$slot} foto — kurangi jumlah yang diunggah.",
            'photos.*.max' => 'Setiap foto maksimal 2 MB.',
            'photos.*.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
        ]);

        $files = array_slice((array) $request->file('photos', []), 0, $slot);

        foreach ($files as $file) {
            $path = $file->store("invitations/{$invitation->getKey()}/gallery", 'public');

            GalleryPhoto::create([
                'invitation_id' => $invitation->getKey(),
                'path' => $path,
                'sort_order' => $invitation->photos()->count() + 1,
            ]);
        }

        return back()->with('status', count($files).' foto berhasil diunggah. Sisa kuota: '.(self::MAX_PHOTOS - $invitation->photos()->count()).'.');
    }

    /**
     * Urutan disimpan dari array id (tombol geser kiri/kanan — docs/07 §3).
     */
    public function reorder(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $validated = $request->validate([
            'order' => ['required', 'array', 'max:'.self::MAX_PHOTOS],
            'order.*' => ['integer'],
        ]);

        $ids = $invitation->photos()->pluck('id');
        $ordered = collect($validated['order'])->filter(fn ($id): bool => $ids->contains((int) $id))->values();

        // id yang tidak dikirim tetap masuk di urutan akhir (aman tombol cepat).
        $ids->diff($ordered)->each(fn ($id) => $ordered->push($id));

        $ordered->each(function ($id, $index): void {
            GalleryPhoto::query()->whereKey($id)->update(['sort_order' => $index + 1]);
        });

        return back()->with('status', 'Urutan galeri diperbarui.');
    }

    /**
     * Latar section Salam→Detail Acara: pilih maks 2 foto dari galeri
     * (kosongkan = matikan — docs/07 §3). Path storage disimpan kolom backgrounds.
     */
    public function setBackgrounds(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $validated = $request->validate([
            'background_ids' => ['nullable', 'array', 'max:2'],
            'background_ids.*' => ['integer'],
        ]);

        $paths = collect($validated['background_ids'] ?? [])
            ->map(fn ($id): ?GalleryPhoto => GalleryPhoto::query()->whereKey($id)->where('invitation_id', $invitation->getKey())->first())
            ->filter()
            ->take(2)
            ->map(fn (GalleryPhoto $photo): string => (string) $photo->path)
            ->values()
            ->all();

        $invitation->forceFill(['backgrounds' => array_values($paths)])->save();

        return back()->with('status', count($paths) === 0
            ? 'Latar dinonaktifkan (foto galeri tetap aman).'
            : 'Foto latar diperbarui.');
    }

    public function destroy(Request $request, Invitation $invitation, GalleryPhoto $photo): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        abort_unless($photo->invitation_id === $invitation->getKey(), 404);

        Storage::disk('public')->delete((string) $photo->path);
        $photo->delete();

        // Buang dari pilihan latar bila foto itu terpakai sebagai latar.
        $backgrounds = collect((array) ($invitation->backgrounds ?? []))
            ->reject(fn ($path): bool => $path === $photo->path)
            ->values()->all();

        if ((array) ($invitation->backgrounds ?? []) !== $backgrounds) {
            $invitation->forceFill(['backgrounds' => $backgrounds])->save();
        }

        return back()->with('status', 'Foto dihapus dari galeri.');
    }

    /**
     * Musik latar: mp3 ≤ 8 MB, menggantikan berkas lama (docs/07 §3).
     */
    public function storeAudio(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        $request->validate([
            'audio' => ['required', 'file', 'mimes:mp3', 'max:'.self::MAX_AUDIO_KB],
        ], [
            'audio.max' => 'Ukuran musik maksimal 8 MB.',
            'audio.mimes' => 'Format musik harus MP3.',
        ]);

        $path = $request->file('audio')->store("invitations/{$invitation->getKey()}/audio", 'public');

        if (filled($invitation->music_path)) {
            Storage::disk('public')->delete((string) $invitation->music_path);
        }

        $invitation->forceFill(['music_path' => $path])->save();

        return back()->with('status', 'Musik latar diperbarui — dengarkan pratinjaunya di bawah.');
    }

    /**
     * Kembali ke musik bawaan tema (hapus berkas unggahan customer).
     */
    public function destroyAudio(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorizeOwner($request, $invitation);

        if (filled($invitation->music_path)) {
            Storage::disk('public')->delete((string) $invitation->music_path);
            $invitation->forceFill(['music_path' => null])->save();
        }

        return back()->with('status', 'Musik kembali ke bawaan tema.');
    }

    private function authorizeOwner(Request $request, Invitation $invitation): void
    {
        abort_unless($invitation->user_id === $request->user()?->getKey(), 404);
    }
}
