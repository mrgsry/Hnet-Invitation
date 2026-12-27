<x-customer-layout>
    <a href="{{ route('customer.invitation.edit', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Editor</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Galeri, Latar & Musik</h1>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="mt-6 space-y-6">
        {{-- ===== Galeri foto ===== --}}
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-gray-700">Foto Galeri</h2>
                <p class="text-xs font-medium {{ $photos->count() >= $maxPhotos ? 'text-red-600' : 'text-gray-500' }}">{{ $photos->count() }}/{{ $maxPhotos }} foto</p>
            </div>

            @if ($photos->count() >= $maxPhotos)
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">Kuota penuh — hapus satu foto untuk mengunggah yang baru.</p>
            @endif

            <form method="POST" action="{{ route('customer.gallery.store', $invitation) }}" enctype="multipart/form-data" class="mt-4">
                @csrf
                <label for="photos" class="block text-sm font-medium text-gray-700">Unggah foto (JPG/PNG/WEBP, maks 2 MB per foto)</label>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <input id="photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple {{ $photos->count() >= $maxPhotos ? 'disabled' : '' }}
                           class="block w-full max-w-md text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper hover:file:bg-brand-dark">
                    <button type="submit" {{ $photos->count() >= $maxPhotos ? 'disabled' : '' }}
                            class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark disabled:opacity-50">Unggah</button>
                </div>
            </form>

            @if ($photos->isNotEmpty())
                <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-5">
                    @foreach ($photos as $photo)
                        <li class="overflow-hidden rounded-xl border border-border">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->path) }}" alt="Foto galeri {{ $loop->iteration }}"
                                 class="aspect-square w-full object-cover" loading="lazy">
                            <div class="flex items-center justify-between gap-1 p-2">
                                <div class="flex gap-1">
                                    @if (! $loop->first)
                                        @php
                                            $orderLeft = $photos->pluck('id')->all();
                                            [$orderLeft[$loop->index - 1], $orderLeft[$loop->index]] = [$orderLeft[$loop->index], $orderLeft[$loop->index - 1]];
                                        @endphp
                                        <form method="POST" action="{{ route('customer.gallery.reorder', $invitation) }}" class="inline">
                                            @csrf
                                            @foreach ($orderLeft as $orderedId)
                                                <input type="hidden" name="order[]" value="{{ $orderedId }}">
                                            @endforeach
                                            <button type="submit" title="Geser kiri" aria-label="Geser kiri"
                                                    class="rounded border border-border px-1.5 py-0.5 text-xs hover:bg-gray-50">←</button>
                                        </form>
                                    @endif
                                    @if (! $loop->last)
                                        @php
                                            $orderRight = $photos->pluck('id')->all();
                                            [$orderRight[$loop->index], $orderRight[$loop->index + 1]] = [$orderRight[$loop->index + 1], $orderRight[$loop->index]];
                                        @endphp
                                        <form method="POST" action="{{ route('customer.gallery.reorder', $invitation) }}" class="inline">
                                            @csrf
                                            @foreach ($orderRight as $orderedId)
                                                <input type="hidden" name="order[]" value="{{ $orderedId }}">
                                            @endforeach
                                            <button type="submit" title="Geser kanan" aria-label="Geser kanan"
                                                    class="rounded border border-border px-1.5 py-0.5 text-xs hover:bg-gray-50">→</button>
                                        </form>
                                    @endif
                                </div>
                                <x-confirm-form action="{{ route('customer.gallery.destroy', [$invitation, $photo]) }}" method="DELETE" label="Hapus" variant="danger"
                                                title="Hapus foto ini?" description="Foto dihapus dari galeri dan berkasnya dari penyimpanan." confirmLabel="Ya, hapus"/>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-5 rounded-xl border border-dashed border-border p-6 text-center text-sm text-gray-500">Belum ada foto. Minimal 1 foto bila fitur galeri aktif.</p>
            @endif
        </section>

        {{-- ===== Latar section (pilih maks 2 dari galeri) ===== --}}
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-700">Latar Section (Salam → Detail Acara)</h2>
            <p class="mt-1 text-xs text-gray-500">Pilih maksimal 2 foto dari galeri sebagai latar; kosongkan untuk mematikan latar.</p>

            <form method="POST" action="{{ route('customer.gallery.backgrounds', $invitation) }}" class="mt-4">
                @csrf
                @if ($photos->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-5">
                        @foreach ($photos as $photo)
                            <label class="relative cursor-pointer overflow-hidden rounded-xl border-2 {{ in_array($photo->path, $backgroundPaths) ? 'border-brand' : 'border-transparent' }}">
                                <input type="checkbox" name="background_ids[]" value="{{ $photo->id }}" {{ in_array($photo->path, $backgroundPaths) ? 'checked' : '' }}
                                       class="peer sr-only">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->path) }}" alt="Pilih sebagai latar"
                                     class="aspect-square w-full object-cover opacity-80 peer-checked:opacity-100" loading="lazy">
                                <span class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full text-xs {{ in_array($photo->path, $backgroundPaths) ? 'bg-brand text-paper' : 'bg-white/80 text-transparent' }}">✓</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-border p-4 text-center text-sm text-gray-500">Unggah foto dulu untuk memilih latar.</p>
                @endif

                <div class="mt-4">
                    <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan Latar</button>
                    @if ($backgroundPaths !== [])
                        <button type="submit" onclick="this.closest('form').reset(); return true;"
                                class="rounded-lg border border-border bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Nonaktifkan semua latar</button>
                    @endif
                </div>
            </form>
        </section>

        {{-- ===== Musik latar ===== --}}
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-700">Musik Latar</h2>

            <form method="POST" action="{{ route('customer.audio.store', $invitation) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-64">
                    <label for="audio" class="block text-sm font-medium text-gray-700">Unggah MP3 (maks 8 MB) — kosongkan untuk pakai musik bawaan tema</label>
                    <input id="audio" name="audio" type="file" accept=".mp3,audio/mpeg" required
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper hover:file:bg-brand-dark">
                </div>
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan Musik</button>
            </form>

            @if (filled($invitation->music_path))
                <div class="mt-4 space-y-2">
                    <audio controls preload="none" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invitation->music_path) }}"
                           class="w-full max-w-md" aria-label="Pratinjau musik undangan"></audio>
                    <div>
                        <x-confirm-form action="{{ route('customer.audio.destroy', $invitation) }}" method="DELETE" label="Kembali ke Musik Bawaan" variant="secondary"
                                        title="Hapus musik unggahan?" description="Undangan akan memakai musik bawaan tema kembali." confirmLabel="Ya, hapus"/>
                    </div>
                </div>
            @else
                <p class="mt-3 text-xs text-gray-500">Saat ini memakai <strong>musik bawaan tema</strong>.</p>
            @endif
        </section>
    </div>
</x-customer-layout>
