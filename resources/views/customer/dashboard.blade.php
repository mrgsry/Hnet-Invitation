<x-customer-layout>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Assalamu'alaikum, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola undangan khitan digital Anda di sini.</p>
        </div>
        <a href="#" class="rounded-full bg-gold px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-ink">
            + Pesan Undangan
        </a>
    </div>

    <section class="mt-8">
        <h2 class="text-lg font-semibold text-ink">Pesanan Saya</h2>
        <div class="mt-3 grid gap-4">
            @forelse ($orders as $order)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <div>
                        <p class="font-semibold text-ink">#{{ $order->order_code }}</p>
                        <p class="text-sm text-gray-500">{{ $order->template?->name ?? 'Belum pilih template' }} — Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</p>
                    </div>
                    <x-badge :status="$order->status" />
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-border bg-white p-8 text-center">
                    <p class="text-sm text-gray-500">Belum ada pesanan. Fitur pemesanan dibuka di Fase 2.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold text-ink">Undangan Saya</h2>
        <div class="mt-3 grid gap-4">
            @forelse ($invitations as $invitation)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <div>
                        <p class="font-semibold text-ink">{{ $invitation->title }}</p>
                        <p class="text-sm text-gray-500">/i/{{ $invitation->slug }} — {{ $invitation->template?->name }}</p>
                    </div>
                    <x-badge :status="$invitation->status" />
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-border bg-white p-8 text-center">
                    <p class="text-sm text-gray-500">Belum ada undangan.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-customer-layout>
