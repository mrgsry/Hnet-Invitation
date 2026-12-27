<x-customer-layout>
    <h1 class="text-2xl font-semibold text-ink">Pesanan Saya</h1>
    <p class="mt-1 text-sm text-gray-500">Riwayat pemesanan undangan beserta status pembayarannya.</p>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    <div class="mt-6 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Template</th>
                    <th class="px-4 py-3">Mode</th>
                    <th class="px-4 py-3">Nominal unik</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-medium text-ink">#{{ $order->order_code }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $order->template?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $order->setup_mode === 'assisted' ? 'Dibantu Tim' : 'Kerjakan Sendiri' }}</td>
                        <td class="px-4 py-3 font-mono text-gray-700">
                            {{ $order->unique_amount !== null ? 'Rp '.number_format((float) $order->unique_amount, 0, ',', '.') : '—' }}
                        </td>
                        <td class="px-4 py-3"><x-badge :status="$order->status" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('customer.order.show', $order) }}" class="font-medium text-brand hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $orders->links('pagination::simple-tailwind') }}
</x-customer-layout>
