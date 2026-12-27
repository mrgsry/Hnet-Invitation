<x-admin-layout>
    @section('title', 'Dashboard')

    <div class="space-y-8">
        <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Ringkasan</h1>

        <!-- Kartu statistik (baris pertama) -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-stat-card label="Pendapatan bulan ini" value="Rp {{ number_format((float) $stats['revenue_month'], 0, ',', '.') }}"/>
            <x-stat-card label="Menunggu verifikasi" value="{{ $stats['orders_waiting_verification'] }}"/>
            <x-stat-card label="Undangan aktif" value="{{ $stats['invitations_published'] }}"/>
            <x-stat-card label="Customer baru bulan ini" value="{{ $stats['customers_month'] }}"/>
            <x-stat-card label="Pengerjaan aktif" value="{{ $stats['works_active'] }}"/>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <!-- Perlu verifikasi -->
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm xl:col-span-2" aria-labelledby="verify-heading">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="verify-heading" class="font-semibold text-gray-800">Perlu Verifikasi</h2>
                    <a href="{{ route('admin.orders.index', ['tab' => 'perlu-verifikasi']) }}" class="text-sm font-medium text-brand hover:underline">Lihat semua</a>
                </div>
                @if ($verificationQueue->isEmpty())
                    <x-empty-state title="Tidak ada order menunggu verifikasi" description="Semua pembayaran sudah diproses."/>
                @else
                    <div class="overflow-x-auto">
                        <table class="hidden w-full text-sm sm:table">
                            <thead class="text-left text-xs uppercase tracking-wide text-gray-400">
                                <tr><th class="pb-2">Order</th><th class="pb-2">Customer</th><th class="pb-2">Template</th><th class="pb-2">Total</th><th class="pb-2">Aksi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($verificationQueue as $order)
                                    <tr class="py-2">
                                        <td class="py-3 font-mono text-xs">{{ $order->order_code }}</td>
                                        <td class="py-3">{{ $order->user?->name ?? '—' }}</td>
                                        <td class="py-3">{{ $order->template?->name ?? '—' }}</td>
                                        <td class="py-3 font-medium">Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</td>
                                        <td class="py-3"><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand hover:underline">Detail</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="space-y-3 sm:hidden">
                            @foreach ($verificationQueue as $order)
                                <a href="{{ route('admin.orders.show', $order) }}" class="block rounded-xl border border-border p-3">
                                    <p class="font-mono text-xs text-gray-500">{{ $order->order_code }}</p>
                                    <p class="text-sm font-medium text-gray-800">{{ $order->user?->name ?? '—' }}</p>
                                    <p class="text-sm">Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            <!-- Grafik pendapatan 6 bulan -->
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="chart-heading">
                <h2 id="chart-heading" class="mb-4 font-semibold text-gray-800">Pendapatan 6 bulan</h2>
                <div class="flex h-48 items-end justify-between gap-2" role="img" aria-label="Grafik batang pendapatan enam bulan terakhir">
                    @foreach ($chart as $bar)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                            <span class="text-[10px] text-gray-400">{{ $bar['total'] > 0 ? 'Rp ' . number_format($bar['total'], 0, ',', '.') : '' }}</span>
                            <div class="w-full rounded-t bg-brand/80 {{ $bar['total'] == 0 ? 'bg-gray-200' : '' }}"
                                 style="height: {{ max(2, (int) round($bar['total'] / $chartMax * 100)) }}%"></div>
                            <span class="text-xs text-gray-500">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <!-- Undangan terbaru -->
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="latest-heading">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="latest-heading" class="font-semibold text-gray-800">Undangan Terbaru</h2>
                    <a href="{{ route('admin.invitations.index') }}" class="text-sm font-medium text-brand hover:underline">Lihat semua</a>
                </div>
                @if ($latestInvitations->isEmpty())
                    <x-empty-state title="Belum ada undangan"/>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($latestInvitations as $invitation)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.invitations.show', $invitation) }}" class="truncate font-medium text-gray-800 hover:text-brand">{{ $invitation->title }}</a>
                                    <p class="truncate text-xs text-gray-500">{{ $invitation->user?->name ?? '—' }} · {{ $invitation->template?->name ?? '—' }}</p>
                                </div>
                                <x-badge :status="$invitation->status"/>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <!-- Pengerjaan aktif -->
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="works-heading">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="works-heading" class="font-semibold text-gray-800">Pengerjaan Aktif</h2>
                    <a href="{{ route('admin.works.index') }}" class="text-sm font-medium text-brand hover:underline">Antrean pengerjaan</a>
                </div>
                @if ($activeWorks->isEmpty())
                    <x-empty-state title="Tidak ada pengerjaan aktif" description="Order layanan dibantu yang dibayar akan muncul di sini."/>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($activeWorks as $order)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.works.show', $order) }}" class="font-mono text-xs text-gray-500 hover:text-brand">{{ $order->order_code }}</a>
                                    <p class="truncate text-sm font-medium text-gray-800">{{ $order->user?->name ?? '—' }} · {{ $order->template?->name ?? '—' }}</p>
                                </div>
                                <x-badge :status="$order->workStatusBadge()"/>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-admin-layout>
