@props(['order', 'bank'])

{{-- Popup pembayaran: muncul saat customer klik "Publikasikan" sebelum
     pembayaran tuntas. Aksi nyata (upload bukti) divalidasi server. --}}
<dialog id="payment-modal"
        class="w-[min(92vw,32rem)] rounded-2xl p-0 backdrop:bg-black/50"
        onclick="if (event.target === this) this.close()">
    <div class="max-h-[85vh] overflow-y-auto p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-gray-800">Selesaikan Pembayaran</h3>
                <p class="mt-1 text-sm text-gray-500">Undangan baru bisa dipublikasikan setelah pembayaran diverifikasi admin.</p>
            </div>
            <form method="dialog">
                <button class="rounded-lg border border-border px-2 py-1 text-sm text-gray-500 hover:bg-gray-50" aria-label="Tutup">✕</button>
            </form>
        </div>

        @if ($order->status === 'pending')
            <p class="mt-5 text-sm text-gray-600">Transfer <strong>tepat</strong> sebesar:</p>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <p class="text-3xl font-bold tracking-tight text-brand">Rp {{ number_format((float) $order->unique_amount, 0, ',', '.') }}</p>
                <button type="button" onclick="navigator.clipboard.writeText('{{ number_format((float) $order->unique_amount, 0, '', '.') }}').then(() => { this.textContent = 'Tersalin ✓' })"
                        class="rounded-lg border border-border bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Salin</button>
            </div>

            <dl class="mt-4 space-y-2 rounded-xl bg-gray-50 p-4 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-gray-500">Bank</dt><dd class="font-medium text-ink">{{ $bank['name'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-500">No. Rekening</dt><dd class="font-mono font-medium text-ink">{{ $bank['account'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-500">Atas Nama</dt><dd class="font-medium text-ink">{{ $bank['holder'] }}</dd></div>
            </dl>
            @if (filled($bank['instruction']))<p class="mt-3 text-xs leading-relaxed text-gray-500">{{ $bank['instruction'] }}</p>@endif
            @if ($order->expires_at)
                <p class="mt-3 text-xs text-amber-700">Batas bayar: {{ $order->expires_at->translatedFormat('d F Y H:i') }}</p>
            @endif

            <form method="POST" action="{{ route('customer.order.proof', $order) }}" enctype="multipart/form-data" class="mt-5 space-y-3">
                @csrf
                <label for="proof-modal" class="block text-sm font-medium text-gray-700">Unggah bukti transfer (JPG/PNG/PDF, maks 2 MB)</label>
                <input id="proof-modal" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required
                       class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper hover:file:bg-brand-dark">
                @error('proof') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <button type="submit" class="w-full rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Saya Sudah Bayar</button>
            </form>
        @elseif ($order->status === 'waiting_verification')
            <p class="mt-5 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-700">
                Bukti transfer sudah terkirim. Verifikasi maksimal 1×24 jam — setelah itu undangan bisa dipublikasikan.
            </p>
        @endif

        <a href="{{ route('customer.order.show', $order) }}" class="mt-5 block rounded-lg border border-border bg-white px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-50">
            Buka halaman pesanan
        </a>
    </div>
</dialog>