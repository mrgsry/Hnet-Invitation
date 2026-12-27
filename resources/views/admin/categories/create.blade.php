<x-admin-layout>
    @section('title', 'Kategori Baru')

    <h1 class="mb-6 text-xl font-bold text-gray-800 sm:text-2xl">Kategori Baru</h1>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="max-w-xl space-y-5 rounded-2xl border border-border bg-white p-6 shadow-sm">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Nama <span class="text-red-500">*</span></label>
            <input id="name" name="name" type="text" required maxlength="80" value="{{ old('name') }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-gray-700">Slug <span class="text-xs font-normal text-gray-400">(kosongkan untuk otomatis)</span></label>
            <input id="slug" name="slug" type="text" value="{{ old('slug') }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 font-mono text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('slug')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="1000"
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('description') }}</textarea>
            @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}"
                       class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            </div>
            <label class="flex items-center gap-2 pt-6 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                Aktif
            </label>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan</button>
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-border px-5 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">Batal</a>
        </div>
    </form>
</x-admin-layout>
