<x-admin-layout>
    @section('title', 'Undangan')

    <div class="space-y-6">
        <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Undangan</h1>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap gap-2" aria-label="Filter status">
                <a href="{{ route('admin.invitations.index') }}"
                   class="rounded-full px-4 py-1.5 text-sm font-medium {{ $activeStatus === '' ? 'bg-brand text-paper' : 'bg-white text-gray-600 hover:bg-gray-50' }} {{ $activeStatus === '' ? '' : 'border border-border' }}">
                    Semua
                </a>
                @foreach ($statuses as $status)
                    <a href="{{ route('admin.invitations.index', ['status' => $status, 'q' => $search]) }}"
                       @if ($activeStatus === $status) aria-current="page" @endif
                       class="rounded-full px-4 py-1.5 text-sm font-medium {{ $activeStatus === $status ? 'bg-brand text-paper' : 'border border-border bg-white text-gray-600 hover:bg-gray-50' }}">
                        {{ ucfirst($status) }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.invitations.index') }}" class="flex gap-2">
                @if ($activeStatus !== '')<input type="hidden" name="status" value="{{ $activeStatus }}">@endif
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari slug / judul / pemilik…"
                       class="w-56 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Pencarian undangan">
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">Cari</button>
            </form>
        </div>

        @if ($invitations->isEmpty())
            <x-empty-state title="Tidak ada undangan ditemukan" description="Coba ubah filter status atau kata pencarian."/>
        @else
            <div class="rounded-2xl border border-border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="hidden w-full text-sm md:table">
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-400">
                            <tr>
                                <th class="px-5 py-3">Judul</th>
                                <th class="px-5 py-3">Pemilik</th>
                                <th class="px-5 py-3">Template</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Views</th>
                                <th class="px-5 py-3">Kadaluarsa</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($invitations as $invitation)
                                <tr>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('admin.invitations.show', $invitation) }}" class="font-medium text-gray-800 hover:text-brand">{{ $invitation->title }}</a>
                                        <p class="font-mono text-xs text-gray-400">/{{ $invitation->slug }}</p>
                                    </td>
                                    <td class="px-5 py-3">{{ $invitation->user?->name ?? '—' }}</td>
                                    <td class="px-5 py-3">{{ $invitation->template?->name ?? '—' }}</td>
                                    <td class="px-5 py-3"><x-badge :status="$invitation->status"/></td>
                                    <td class="px-5 py-3">{{ number_format($invitation->view_count) }}</td>
                                    <td class="px-5 py-3 text-xs text-gray-500">{{ $invitation->expires_at?->format('d M Y') ?? '—' }}</td>
                                    <td class="px-5 py-3 text-right"><a href="{{ route('admin.invitations.show', $invitation) }}" class="font-medium text-brand hover:underline">Lihat</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <!-- Kartu bertumpuk < 768px -->
                    <ul class="divide-y divide-border md:hidden">
                        @foreach ($invitations as $invitation)
                            <li class="px-4 py-3">
                                <a href="{{ route('admin.invitations.show', $invitation) }}" class="font-medium text-gray-800 hover:text-brand">{{ $invitation->title }}</a>
                                <p class="font-mono text-xs text-gray-400">/{{ $invitation->slug }}</p>
                                <p class="text-xs text-gray-500">{{ $invitation->user?->name ?? '—' }} · {{ $invitation->template?->name ?? '—' }}</p>
                                <div class="mt-1 flex items-center gap-2">
                                    <x-badge :status="$invitation->status"/>
                                    <span class="text-xs text-gray-400">{{ $invitation->view_count }} views</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{ $invitations->links() }}
        @endif
    </div>
</x-admin-layout>
