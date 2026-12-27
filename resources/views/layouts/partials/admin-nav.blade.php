@php
    $nav = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10', 'exact' => true],
        ['route' => 'admin.orders.index', 'label' => 'Order', 'icon' => 'M3 7h18M3 12h18M3 17h12', 'badge' => $pendingVerificationCount ?? 0],
        ['route' => 'admin.works.index', 'label' => 'Pengerjaan', 'icon' => 'M9 5h6M9 3h6v4H9zM5 7h14v14H5zM8 12h8M8 16h5'],
        ['route' => 'admin.chat.index', 'label' => 'Chat', 'icon' => 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z', 'badge' => $chatUnreadCount ?? 0],
        ['route' => 'admin.invitations.index', 'label' => 'Undangan', 'icon' => 'M16 12a4 4 0 10-8 0 4 4 0 008 0zM3 20c1-4 4-6 9-6s8 2 9 6'],
        ['route' => 'admin.templates.index', 'label' => 'Template', 'icon' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
        ['route' => 'admin.categories.index', 'label' => 'Kategori', 'icon' => 'M3 6h18M3 12h18M3 18h18'],
        ['route' => 'admin.customers.index', 'label' => 'Customer', 'icon' => 'M16 14a4 4 0 10-8 0M4 20c0-3 3-5 8-5s8 2 8 5'],
        ['route' => 'admin.settings.index', 'label' => 'Pengaturan', 'icon' => 'M12 8a4 4 0 100 8 4 4 0 000-8zM4 12h1M19 12h1M12 4v1M12 19v1'],
    ];
@endphp

<nav {{ ($mobile ?? false) ? '' : 'class="flex flex-col gap-1 px-3 py-4"' }} aria-label="Menu admin">
    @foreach ($nav as $item)
        @php
            $active = $item['exact'] ?? false
                ? request()->routeIs($item['route'])
                : request()->routeIs($item['route'].'*');
        @endphp
        <a href="{{ route($item['route']) }}"
           @if ($active) aria-current="page" @endif
           class="{{ ($mobile ?? false) ? 'flex items-center gap-3 rounded-lg px-4 py-3 text-sm ' : 'flex items-center gap-3 rounded-lg px-3 py-2 text-sm ' }}
                  {{ $active
                      ? 'bg-brand font-semibold text-white'
                      : 'font-medium text-gray-600 hover:bg-brand/5 hover:text-brand' }}">
            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
            </svg>
            <span class="flex-1">{{ $item['label'] }}</span>
            @if (($item['badge'] ?? 0) > 0)
                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-semibold text-white">
                    {{ $item['badge'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
