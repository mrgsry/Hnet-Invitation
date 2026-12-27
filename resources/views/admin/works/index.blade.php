<x-admin-layout>
    @section('title', 'Pengerjaan')

    <div class="space-y-6">
        <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Antrean Pengerjaan — Dibantu Admin</h1>

        @if ($works->isEmpty())
            <x-empty-state title="Tidak ada pengerjaan aktif" description="Order assisted yang sudah dibayar akan muncul di antrean ini."/>
        @else
            <div class="rounded-2xl border border-border bg-white shadow-sm">
                <ul class="divide-y divide-border">
                    @foreach ($works as $order)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('admin.works.show', $order) }}" class="font-mono text-xs text-gray-400 hover:text-brand">{{ $order->order_code }}</a>
                                <p class="truncate text-sm font-medium text-gray-800">
                                    {{ $order->user?->name ?? '—' }} · {{ $order->template?->name ?? '—' }}
                                </p>
                                <p class="text-xs text-gray-400">
                                    Tenggat 24 jam kerja sejak dibayar: {{ $order->paid_at?->copy()->addWeekday()?->format('d M Y H:i') ?? '—' }} ·
                                    brief {{ filled($order->brief?->child_name) ? 'terisi' : 'belum terisi' }}
                                    @if (filled($order->review_reminded_at))
                                        · <span class="font-medium text-amber-600">diingatkan {{ $order->review_reminded_at->format('d M Y, H:i') }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-badge :status="$order->workStatusBadge()"/>
                                <a href="{{ route('admin.works.show', $order) }}" class="rounded-lg bg-brand px-4 py-1.5 text-sm font-medium text-paper hover:bg-brand-dark">Kerjakan</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{ $works->links() }}
        @endif
    </div>
</x-admin-layout>
