<x-customer-layout>
    <a href="{{ route('customer.invitation.show', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Ringkasan undangan</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Kelola Tamu</h1>
    <p class="mt-1 text-sm text-gray-500">{{ $invitation->title }} · {{ $guests->count() }} tamu terdaftar</p>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    @if (is_array($importReport))
        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800" role="status">
            <p class="font-semibold">Import selesai: {{ $importReport['added'] }} berhasil, {{ count($importReport['skipped']) }} dilewati.</p>
            @if (count($importReport['skipped']) > 0)
                <ul class="mt-2 list-disc space-y-0.5 ps-5 text-xs">
                    @foreach ($importReport['skipped'] as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        {{-- Tambah manual --}}
        <form method="POST" action="{{ route('customer.guest.store', $invitation) }}" class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-sm font-semibold text-gray-700">Tambah Tamu Manual</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Nama <span class="text-red-500">*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="60" required
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="wa_number" class="block text-sm font-medium text-gray-700">No. WA (opsional, 08…/62…)</label>
                    <input id="wa_number" name="wa_number" value="{{ old('wa_number') }}" maxlength="20"
                           class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    @error('wa_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="submit" class="mt-4 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Tambah</button>
        </form>

        {{-- Import CSV --}}
        <form method="POST" action="{{ route('customer.guest.import', $invitation) }}" enctype="multipart/form-data" class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            @csrf
            <h2 class="text-sm font-semibold text-gray-700">Import CSV</h2>
            <p class="mt-1 text-xs text-gray-500">Kolom fleksibel: <code>Nama</code> saja atau <code>Nama, WA</code>. Pemisah koma / titik-koma / tab. Maks 500 KB.</p>
            <input name="csv" type="file" accept=".csv,text/csv" required
                   class="mt-3 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper hover:file:bg-brand-dark">
            @error('csv') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            <div class="mt-3 flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Import</button>
                <a href="{{ route('customer.guest.export', $invitation) }}" class="text-sm font-medium text-brand hover:underline">⬇ Ekspor CSV</a>
            </div>
        </form>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Link Personal</th>
                        <th class="px-4 py-3">WA</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($guests as $guest)
                        @php $guestUrl = route('invitation.guest', ['slug' => $invitation->slug, 'token' => $guest->token]); @endphp
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink">{{ $guest->name }}</td>
                            <td class="px-4 py-3">
                                <button type="button" onclick="navigator.clipboard.writeText('{{ $guestUrl }}').then(() => { this.textContent = 'Tersalin ✓' })"
                                        class="rounded-lg border border-border bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">Salin link</button>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $guest->wa_number ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $guest->is_sent ? 'bg-emerald-100 text-emerald-800 ring-emerald-600/20' : 'bg-gray-100 text-gray-600 ring-gray-500/20' }}">
                                    {{ $guest->is_sent ? 'Terkirim' : 'Belum' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-2">
                                    @if ($guest->wa_number)
                                        <a href="https://wa.me/{{ $guest->wa_number }}?text={{ rawurlencode('Assalamualaikum '.$guest->name.', undangan ada di: '.$guestUrl) }}"
                                           target="_blank" rel="noopener" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">Kirim WA</a>
                                    @endif
                                    <x-confirm-form action="{{ route('customer.guest.retoken', [$invitation, $guest]) }}" method="POST" label="Reset Token" variant="secondary"
                                                    title="Reset token tamu?" description="Link personal lama akan mati dan diganti token baru." confirmLabel="Ya, reset"/>
                                    <x-confirm-form action="{{ route('customer.guest.destroy', [$invitation, $guest]) }}" method="DELETE" label="Hapus" variant="danger"
                                                    title="Hapus tamu {{ $guest->name }}?" description="Tamu dihapus dari daftar undangan ini." confirmLabel="Ya, hapus"/>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada tamu — tambah manual atau import CSV di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-customer-layout>
