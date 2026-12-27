<x-admin-layout>
    @section('title', 'Chat Pelanggan')

    <h1 class="text-2xl font-bold text-gray-800">Chat Pelanggan</h1>
    <p class="mt-1 text-sm text-gray-500">Percakapan per pesanan — fase bot dijawab asisten otomatis, fase langsung ditangani admin di sini.</p>

    <div class="mt-6 overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Pesanan</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Pesan Terakhir</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Aktivitas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($conversations as $conversation)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.chat.show', $conversation) }}" class="font-medium text-brand hover:underline">
                                #{{ $conversation->order?->order_code ?? '—' }}
                            </a>
                            <p class="text-xs text-gray-500">{{ $conversation->order?->template?->name ?? '—' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-800">{{ $conversation->user?->name ?? '—' }}</p>
                            <p class="text-xs text-gray-500">{{ $conversation->user?->phone ?? '' }}</p>
                        </td>
                        <td class="max-w-xs px-4 py-3">
                            <p class="truncate text-gray-700">{{ \Illuminate\Support\Str::limit($conversation->lastMessage?->body ?? '—', 70) }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($conversation->status === 'live')
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Langsung</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">Asisten</span>
                            @endif
                            @if ($conversation->unread_count > 0)
                                <span class="ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-semibold text-white">{{ $conversation->unread_count }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            {{ $conversation->last_message_at?->translatedFormat('d M H:i') ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">
                            Belum ada percakapan. Chat customer muncul otomatis saat mereka menulis dari halaman pesanan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $conversations->links() }}
</x-admin-layout>