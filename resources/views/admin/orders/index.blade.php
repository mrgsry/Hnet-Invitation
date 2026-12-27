<x-admin-layout>
    @section('title', 'Order')

    <div class="space-y-6">
        <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Order & Verifikasi Pembayaran</h1>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap gap-2" aria-label="Tab order">
                @php
                    $tabLabels = [
                        'perlu-verifikasi' => 'Perlu Verifikasi',
                        'dibayar' => 'Dibayar',
                        'ditolak' => 'Ditolak',
                        'kadaluarsa' => 'Kadaluarsa',
                        'belum-bayar' => 'Belum Bayar',
                    ];
                @endphp
                @foreach ($tabs as $tab)
                    <a href="{{ route('admin.orders.index', ['tab' => $tab, 'q' => $search]) }}"
                       @if ($activeTab === $tab) aria-current="page" @endif
                       class="rounded-full px-4 py-1.5 text-sm font-medium {{ $activeTab === $tab ? 'bg-brand text-paper' : 'border border-border bg-white text-gray-600 hover:bg-gray-50' }}">
                        {{ $tabLabels[$tab] }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex gap-2">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari invoice / customer…"
                       class="w-56 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Pencarian order">
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">Cari</button>
            </form>
        </div>

        @if ($orders->isEmpty())
            <x-empty-state title="Tidak ada order di tab ini"/>
        @else
            <div class="rounded-2xl border border-border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="hidden w-full text-sm md:table">
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-400">
                            <tr>
                                <th class="px-5 py-3">Invoice</th>
                                <th class="px-5 py-3">Customer</th>
                                <th class="px-5 py-3">Template</th>
                                <th class="px-5 py-3">Total</th>
                                <th class="px-5 py-3">Bukti</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="px-5 py-3 font-mono text-xs">{{ $order->order_code }}</td>
                                    <td class="px-5 py-3">
                                        {{ $order->user?->name ?? '—' }}
                                        <p class="text-xs text-gray-400">{{ $order->user?->phone ?? '' }}</p>
                                    </td>
                                    <td class="px-5 py-3">{{ $order->template?->name ?? '—' }}</td>
                                    <td class="px-5 py-3 font-medium">Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3 text-center">{{ filled($order->payment_proof) ? '✓' : '–' }}</td>
                                    <td class="px-5 py-3"><x-badge :status="$order->status"/></td>
                                    <td class="px-5 py-3 text-right"><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand hover:underline">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="divide-y divide-border md:hidden">
                        @foreach ($orders as $order)
                            <li class="px-4 py-3">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs text-gray-500 hover:text-brand">{{ $order->order_code }}</a>
                                <p class="text-sm font-medium text-gray-800">{{ $order->user?->name ?? '—' }}</p>
                                <p class="text-sm">Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</p>
                                <x-badge :status="$order->status" class="mt-1"/>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{ $orders->links() }}
        @endif
    </div>
</x-admin-layout>
