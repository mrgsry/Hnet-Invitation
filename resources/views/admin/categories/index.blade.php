<x-admin-layout>
    @section('title', 'Kategori')

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Kategori Template</h1>
            <a href="{{ route('admin.categories.create') }}"
               class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">
                + Kategori Baru
            </a>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state title="Belum ada kategori" description="Buat kategori pertama untuk mengelompokkan template.">
                <a href="{{ route('admin.categories.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-paper hover:bg-brand-dark">Buat kategori</a>
            </x-empty-state>
        @else
            <div class="rounded-2xl border border-border bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="hidden w-full text-sm sm:table">
                        <thead class="text-left text-xs uppercase tracking-wide text-gray-400">
                            <tr>
                                <th class="px-5 py-3">Nama</th>
                                <th class="px-5 py-3">Slug</th>
                                <th class="px-5 py-3">Template</th>
                                <th class="px-5 py-3">Aktif</th>
                                <th class="px-5 py-3">Urutan</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($categories as $category)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-gray-800">{{ $category->name }}</td>
                                    <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ $category->slug }}</td>
                                    <td class="px-5 py-3">{{ $category->templates_count }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex h-5 items-center rounded-full px-2 text-xs font-medium {{ $category->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3">{{ $category->sort_order }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="font-medium text-brand hover:underline">Ubah</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <!-- Kartu bertumpuk < 640px (docs/04 §8) -->
                    <ul class="divide-y divide-border sm:hidden">
                        @foreach ($categories as $category)
                            <li class="px-4 py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-medium text-gray-800">{{ $category->name }}</p>
                                    <span class="text-xs {{ $category->is_active ? 'text-emerald-600' : 'text-gray-400' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </div>
                                <p class="font-mono text-xs text-gray-500">{{ $category->slug }} · {{ $category->templates_count }} template</p>
                                <a href="{{ route('admin.categories.edit', $category) }}" class="mt-1 inline-block text-sm font-medium text-brand hover:underline">Ubah</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{ $categories->links() }}
        @endif
    </div>
</x-admin-layout>
