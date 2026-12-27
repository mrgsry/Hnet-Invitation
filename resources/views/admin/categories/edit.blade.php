<x-admin-layout>
    @section('title', 'Ubah Kategori')

    <h1 class="mb-6 text-xl font-bold text-gray-800 sm:text-2xl">Ubah Kategori: {{ $category->name }}</h1>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="max-w-xl space-y-5 rounded-2xl border border-border bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Nama <span class="text-red-500">*</span></label>
            <input id="name" name="name" type="text" required maxlength="80" value="{{ old('name', $category->name) }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-gray-700">Slug</label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 font-mono text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('slug')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="1000"
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $category->sort_order) }}"
                       class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            </div>
            <label class="flex items-center gap-2 pt-6 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }} class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                Aktif
            </label>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan</button>
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-border px-5 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">Batal</a>
        </div>
    </form>

    <div class="mt-6 max-w-xl">
        <x-confirm-form
            action="{{ route('admin.categories.destroy', $category) }}"
            method="DELETE"
            label="Hapus kategori"
            variant="danger"
            title="Hapus kategori {{ $category->name }}?"
            description="Hanya bisa dilakukan bila kategori masih kosong (tanpa template). Aksi tidak bisa dibatalkan."
            confirmLabel="Ya, hapus">
        </x-confirm-form>
    </div>
</x-admin-layout>
