<x-customer-layout>
    <a href="{{ route('customer.dashboard') }}" class="text-sm font-medium text-brand hover:underline">← Undangan saya</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-ink">{{ $invitation->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $invitation->template?->name ?? '—' }} · /{{ $invitation->slug }}</p>
        </div>
        <x-badge :status="$invitation->status" />
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-gray-700">Kelengkapan Undangan</h2>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
            </div>
            <p class="mt-1 text-xs text-gray-500">{{ $percent }}% lengkap</p>

            <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                @foreach ($checklist as $item)
                    <li class="flex items-center gap-2 text-sm {{ $item['done'] ? 'text-gray-600' : 'text-amber-700' }}">
                        <span class="flex h-5 w-5 flex-none items-center justify-center rounded-full text-xs {{ $item['done'] ? 'bg-emerald-500 text-white' : 'bg-amber-100 text-amber-700' }}">
                            {{ $item['done'] ? '✓' : '!' }}
                        </span>
                        {{ $item['label'] }}
                    </li>
                @endforeach
            </ul>

            <div class="mt-5 flex flex-wrap gap-2 text-sm">
                <a href="{{ route('customer.invitation.edit', $invitation) }}" class="rounded-lg bg-brand px-4 py-2 font-medium text-paper hover:bg-brand-dark">Buka Editor</a>
                <a href="{{ route('customer.gallery.index', $invitation) }}" class="rounded-lg border border-border bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50">Galeri & Musik</a>
                <a href="{{ route('customer.guest.index', $invitation) }}" class="rounded-lg border border-border bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50">Tamu & Broadcast</a>
                <a href="{{ route('customer.invitation.preview', $invitation) }}" target="_blank" rel="noopener" class="rounded-lg border border-border bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50">Pratinjau</a>
            </div>
        </section>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Statistik</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Dilihat tamu</dt><dd class="font-semibold text-ink">{{ number_format($invitation->view_count) }}×</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Total tamu</dt><dd class="font-semibold text-ink">{{ $guestStats['total'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">WA terkirim</dt><dd class="font-semibold text-ink">{{ $guestStats['sent'] }}</dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Publikasi</h2>
                @if ($invitation->status === 'published')
                    <p class="mt-3 truncate rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">{{ route('invitation.show', ['slug' => $invitation->slug]) }}</p>
                    <div class="mt-3 flex flex-wrap gap-2 text-sm">
                        <button type="button" onclick="navigator.clipboard.writeText('{{ route('invitation.show', ['slug' => $invitation->slug]) }}').then(() => { this.textContent = 'Link tersalin ✓' })" class="rounded-lg border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">Salin link</button>
                        <x-confirm-form action="{{ route('customer.invitation.unpublish', $invitation) }}" method="POST" label="Turunkan" variant="secondary"
                                        title="Turunkan undangan dari tayang?" description="Tamu tidak bisa mengakses undangan sampai Anda publikasikan lagi." confirmLabel="Ya, turunkan"/>
                    </div>
                @else
                    <a href="{{ route('customer.invitation.publish.show', $invitation) }}" class="mt-3 block rounded-lg bg-emerald-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-emerald-700">Publikasikan</a>
                @endif
            </section>
        </aside>
    </div>
</x-customer-layout>
