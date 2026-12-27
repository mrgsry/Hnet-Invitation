<x-customer-layout>
    @php $publicUrl = route('invitation.show', ['slug' => $invitation->slug]); @endphp

    <a href="{{ route('customer.invitation.show', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Ringkasan undangan</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Publikasikan Undangan</h1>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    @php $paymentSettled = $invitation->order?->isPaymentSettled() ?? true @endphp

    @if (! $paymentSettled)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Pembayaran belum selesai — undangan baru bisa tayang setelah pembayaran diverifikasi admin.
        </div>
    @endif

    @if ($invitation->status === 'published')
        <section class="mt-6 rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-emerald-700">Undangan sedang tayang 🎉</h2>
            <p class="mt-2 text-sm text-gray-600">Bagikan tautan berikut ke keluarga & tamu Anda:</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <code class="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-800">{{ $publicUrl }}</code>
                <button type="button" onclick="navigator.clipboard.writeText('{{ $publicUrl }}').then(() => { this.textContent = 'Tersalin ✓' })"
                        class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Salin</button>
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="rounded-lg border border-border bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Buka</a>
            </div>
            <p class="mt-4 text-xs text-gray-500">Masa aktif sampai: {{ $invitation->expires_at?->translatedFormat('d F Y') ?? '—' }}</p>
            <div class="mt-5">
                <x-confirm-form action="{{ route('customer.invitation.unpublish', $invitation) }}" method="POST" label="Turunkan ke Draft" variant="secondary"
                                title="Turunkan undangan dari tayang?" description="Tamu tidak bisa mengakses undangan sampai Anda publikasikan lagi." confirmLabel="Ya, turunkan"/>
            </div>
        </section>
    @endif

    <section class="mt-6 rounded-2xl border border-border bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold text-gray-700">Checklist Kelengkapan</h2>
        <ul class="mt-4 space-y-3">
            @foreach ($checklist as $item)
                <li class="flex items-center gap-3 text-sm">
                    <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full text-xs {{ $item['done'] ? 'bg-emerald-500 text-white' : 'bg-amber-100 text-amber-700' }}">
                        {{ $item['done'] ? '✓' : '!' }}
                    </span>
                    <span class="{{ $item['done'] ? 'text-gray-600' : 'font-medium text-amber-700' }}">{{ $item['label'] }}</span>
                </li>
            @endforeach
        </ul>

        <div class="mt-3 h-2 w-full max-w-sm overflow-hidden rounded-full bg-gray-100">
            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
        </div>
        <p class="mt-1 text-xs text-gray-500">{{ $percent }}% lengkap</p>

        @if ($invitation->status !== 'published')
            @if ($isComplete && $paymentSettled)
                <div class="mt-6">
                    <x-confirm-form action="{{ route('customer.invitation.publish', $invitation) }}" method="POST" label="Publikasikan Sekarang" variant="primary"
                                    title="Publikasikan undangan?" description="Undangan tayang di tautan publik dan tamu bisa mengaksesnya. Masa aktif mengikuti tanggal acara +30 hari." confirmLabel="Ya, tayangkan"/>
                </div>
            @elseif ($isComplete)
                {{-- Pembayaran belum tuntas: tombol publikasi membuka popup pembayaran, bukan submit publish. --}}
                <div class="mt-6">
                    <button type="button" onclick="document.getElementById('payment-modal').showModal()"
                            class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">
                        Publikasikan Sekarang
                    </button>
                    <p class="mt-2 text-xs text-gray-500">Pembayaran belum selesai — selesaikan pembayaran untuk menayangkan undangan.</p>
                </div>
                <x-payment-modal :order="$invitation->order" :bank="$bank"/>
            @else
                <p class="mt-6 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    Lengkapi semua butir di atas sebelum mempublikasikan —
                    <a href="{{ route('customer.invitation.edit', $invitation) }}" class="font-medium underline">lanjut ke editor</a>.
                </p>
            @endif
        @endif
    </section>
</x-customer-layout>
