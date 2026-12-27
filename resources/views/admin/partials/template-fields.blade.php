<div class="rounded-2xl border border-border bg-white p-6 shadow-sm">
    <h2 class="font-semibold text-gray-800">Informasi Template</h2>

    <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori <span class="text-red-500">*</span></label>
            <select id="category_id" name="category_id" required
                    class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                <option value="">— pilih kategori —</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" {{ old('category_id', $template->category_id ?? '') == $id ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            @error('category_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Nama <span class="text-red-500">*</span></label>
            <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name', $template->name ?? '') }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-medium text-gray-700">Slug <span class="text-xs font-normal text-gray-400">(otomatis bila kosong)</span></label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $template->slug ?? '') }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 font-mono text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('slug')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="folder_path" class="block text-sm font-medium text-gray-700">Folder Tema <span class="text-red-500">*</span></label>
            <select id="folder_path" name="folder_path" required
                    class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                <option value="">— pilih folder tema —</option>
                @foreach ($themes as $value => $label)
                    <option value="{{ $value }}" {{ old('folder_path', $template->folder_path ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('folder_path')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="price" class="block text-sm font-medium text-gray-700">Harga (Rp) <span class="text-red-500">*</span></label>
            <input id="price" name="price" type="number" required min="0" step="1000" value="{{ old('price', $template->price ?? '') }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="discount_price" class="block text-sm font-medium text-gray-700">Harga Promo (opsional)</label>
            <input id="discount_price" name="discount_price" type="number" min="0" step="1000" value="{{ old('discount_price', $template->discount_price ?? '') }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            @error('discount_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="thumbnail" class="block text-sm font-medium text-gray-700">Thumbnail (JPG/PNG/WebP, maks 1 MB)</label>
            <input id="thumbnail" name="thumbnail" type="file" accept=".jpg,.jpeg,.png,.webp"
                   class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand/10 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand hover:file:bg-brand/20">
            @if (isset($template) && filled($template->thumbnail_path))
                <p class="mt-1 text-xs text-gray-500">Saat ini: {{ $template->thumbnail_path }}</p>
            @endif
            @error('thumbnail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="sort_order" class="block text-sm font-medium text-gray-700">Urutan</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $template->sort_order ?? 0) }}"
                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>

        <div class="md:col-span-2">
            <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="2000"
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('description', $template->description ?? '') }}</textarea>
            @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <fieldset class="md:col-span-2">
            <legend class="text-sm font-medium text-gray-700">Flag</legend>
            <div class="mt-2 flex flex-wrap gap-4 text-sm text-gray-700">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $template->is_active ?? true) ? 'checked' : '' }} class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                    Aktif
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $template->is_featured ?? false) ? 'checked' : '' }} class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                    Featured
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_free_trial" value="1" {{ old('is_free_trial', $template->is_free_trial ?? false) ? 'checked' : '' }} class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                    Trial Gratis
                </label>
            </div>
        </fieldset>
    </div>
</div>
