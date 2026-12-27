<x-admin-layout>
    @section('title', 'Customer')

    <div class="space-y-6">
        <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Customer</h1>

        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / email / WA…"
                   class="w-64 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Pencarian customer">
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">Cari</button>
        </form>

        @if ($customers->isEmpty())
            <x-empty-state title="Belum ada customer" description="Registrasi customer akan muncul di sini."/>
        @else
            <div class="rounded-2xl border border-border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="hidden w-full text-sm md:table">
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-400">
                            <tr>
                                <th class="px-5 py-3">Nama</th>
                                <th class="px-5 py-3">Email / WA</th>
                                <th class="px-5 py-3">Terdaftar</th>
                                <th class="px-5 py-3">Undangan</th>
                                <th class="px-5 py-3">Order Dibayar</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($customers as $customer)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-gray-800">{{ $customer->name }}</td>
                                    <td class="px-5 py-3 text-xs">
                                        {{ $customer->email }}<br>
                                        <span class="font-mono text-gray-400">{{ $customer->phone ?? '—' }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-gray-500">{{ $customer->created_at?->format('d M Y') }}</td>
                                    <td class="px-5 py-3">{{ $customer->invitations_count }}</td>
                                    <td class="px-5 py-3">{{ $customer->paid_orders_count }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex h-5 items-center rounded-full px-2 text-xs font-medium {{ $customer->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-600' }}">
                                            {{ $customer->is_active ? 'Aktif' : 'Diblokir' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-brand hover:underline">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <ul class="divide-y divide-border md:hidden">
                        @foreach ($customers as $customer)
                            <li class="px-4 py-3">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-gray-800 hover:text-brand">{{ $customer->name }}</a>
                                <p class="text-xs text-gray-500">{{ $customer->email }}</p>
                                <p class="text-xs">{{ $customer->invitations_count }} undangan · {{ $customer->paid_orders_count }} order dibayar · {{ $customer->is_active ? 'aktif' : 'diblokir' }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{ $customers->links() }}
        @endif
    </div>
</x-admin-layout>
