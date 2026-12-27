@props(['title' => 'Belum ada data', 'description' => null])

<div class="rounded-2xl border border-dashed border-border bg-white/60 px-6 py-12 text-center">
    <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-4l-1.5 2h-5L12 13H4"/>
    </svg>
    <h3 class="mt-4 text-base font-semibold text-gray-700">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 text-sm text-gray-500">{{ $description }}</p>
    @endif
    @isset($slot)
        <div class="mt-5">{{ $slot }}</div>
    @endisset
</div>
