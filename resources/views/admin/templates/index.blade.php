<x-admin-layout>
    @section('title', 'Template')

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Template Undangan</h1>
            <a href="{{ route('admin.templates.create') }}"
               class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">
                + Template Baru
            </a>
        </div>

        @if ($templates->isEmpty())
            <x-empty-state title="Belum ada template" description="Buat template pertama agar muncul di katalog publik.">
                <a href="{{ route('admin.templates.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">Buat template</a>
            </x-empty-state>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($templates as $template)
                    <article class="overflow-hidden rounded-2xl border border-border bg-white shadow-sm">
                        <img src="{{ $template->thumbnailUrl() }}" alt="Thumbnail {{ $template->name }}" loading="lazy"
                             class="h-44 w-full object-cover">
                        <div class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h2 class="truncate font-semibold text-gray-800">{{ $template->name }}</h2>
                                    <p class="truncate text-xs text-gray-500">{{ $template->category?->name ?? '—' }} · tema: {{ $template->themeFolder() }}</p>
                                </div>
                                <p class="shrink-0 text-right text-sm">
                                    <span class="font-semibold text-brand">{{ $template->priceLabel() }}</span>
                                    @if ($template->hasPromo())
                                        <s class="block text-xs text-gray-400">{{ $template->originalPriceLabel() }}</s>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <span class="inline-flex h-5 items-center rounded-full px-2 text-xs font-medium {{ $template->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $template->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                @if ($template->is_featured)
                                    <span class="inline-flex h-5 items-center rounded-full bg-amber-100 px-2 text-xs font-medium text-amber-700">Featured</span>
                                @endif
                                @if ($template->is_free_trial)
                                    <span class="inline-flex h-5 items-center rounded-full bg-sky-100 px-2 text-xs font-medium text-sky-700">Trial</span>
                                @endif
                            </div>

                            <div class="flex gap-3 pt-1">
                                <a href="{{ route('admin.templates.edit', $template) }}" class="text-sm font-medium text-brand hover:underline">Ubah</a>
                                <a href="{{ route('public.template.show', $template) }}" class="text-sm font-medium text-gray-500 hover:underline" target="_blank" rel="noopener">Lihat katalog</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{ $templates->links() }}
        @endif
    </div>
</x-admin-layout>
