<x-admin-layout>
    @section('title', 'Customer: '.$customer->name)

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('admin.customers.index') }}" class="text-sm font-medium text-brand hover:underline">← Semua customer</a>
                <h1 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">{{ $customer->name }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $customer->email }} · {{ $customer->phone ?? '—' }} · terdaftar {{ $customer->created_at?->format('d M Y') }}</p>
                <span class="mt-2 inline-flex h-6 items-center rounded-full px-2.5 text-xs font-medium {{ $customer->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-600' }}">
                    {{ $customer->is_active ? 'Aktif' : 'Diblokir' }}
                </span>
            </div>

            <x-confirm-form
                action="{{ route('admin.customers.toggle', $customer) }}"
                label="{{ $customer->is_active ? 'Blokir akun' : 'Buka blokir' }}"
                variant="{{ $customer->is_active ? 'danger' : 'primary' }}"
                title="{{ $customer->is_active ? 'Blokir '.$customer->name.'?' : 'Buka blokir '.$customer->name.'?' }}"
                description="{{ $customer->is_active
                    ? 'Customer tidak bisa login lagi. Undangan published miliknya tetap berjalan sampai expired.'
                    : 'Customer bisa login kembali seperti biasa.' }}"
                confirmLabel="{{ $customer->is_active ? 'Ya, blokir' : 'Ya, buka' }}"/>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="cust-invitations">
                <h2 id="cust-invitations" class="mb-3 font-semibold text-gray-800">Undangan ({{ $customer->invitations_count }})</h2>
                @forelse ($invitations as $invitation)
                    <ul class="divide-y divide-border">
                        @foreach ($invitations as $invitation)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <a href="{{ route('admin.invitations.show', $invitation) }}" class="text-sm text-gray-800 hover:text-brand">{{ $invitation->title }}</a>
                                <x-badge :status="$invitation->status"/>
                            </li>
                        @endforeach
                    </ul>
                @empty
                    <p class="text-sm text-gray-500">Belum ada undangan.</p>
                @endforelse
                {{ $invitations->links('pagination::simple-tailwind') }}
            </section>

            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="cust-orders">
                <h2 id="cust-orders" class="mb-3 font-semibold text-gray-800">Order ({{ $customer->orders_count }})</h2>
                @forelse ($orders as $order)
                    <ul class="divide-y divide-border">
                        @foreach ($orders as $order)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs text-gray-600 hover:text-brand">{{ $order->order_code }}</a>
                                <span class="text-xs text-gray-400">Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</span>
                                <x-badge :status="$order->status"/>
                            </li>
                        @endforeach
                    </ul>
                @empty
                    <p class="text-sm text-gray-500">Belum ada order.</p>
                @endforelse
                {{ $orders->links('pagination::simple-tailwind') }}
            </section>
        </div>
    </div>
</x-admin-layout>
