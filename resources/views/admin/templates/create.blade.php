<x-admin-layout>
    @section('title', 'Template Baru')

    <h1 class="mb-6 text-xl font-bold text-gray-800 sm:text-2xl">Template Baru</h1>

    <div class="mb-6 rounded-2xl border border-border bg-white p-6 shadow-sm">
        <h2 class="font-semibold text-gray-800">Pasang Tema dari ZIP</h2>
        <p class="mt-1 text-xs text-gray-500">
            Struktur arsip: <code class="rounded bg-gray-100 px-1">template.json</code> (manifest: folder, name, version, description, defaults, settings_schema) +
            <code class="rounded bg-gray-100 px-1">views/index.blade.php</code> (tanpa <code class="rounded bg-gray-100 px-1">{{ '@php' }}</code> / <code class="rounded bg-gray-100 px-1">{{ '{!!' }}</code>) +
            <code class="rounded bg-gray-100 px-1">public/</code> (aset statis). Folder sama dengan versi lebih baru = mode update.
            Maks {{ (int) (config('platform.theme_zip.max_kb', 20480) / 1024) }} MB.
        </p>

        <form method="POST" action="{{ route('admin.templates.zip-install') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-0 flex-1 basis-64">
                <label for="theme_zip" class="block text-sm font-medium text-gray-700">File ZIP tema</label>
                <input id="theme_zip" name="theme_zip" type="file" accept=".zip,application/zip" required
                       class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand/10 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand hover:file:bg-brand/20">
                @error('theme_zip')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="rounded-lg border border-brand px-4 py-2 text-sm font-medium text-brand hover:bg-brand/5">Pasang Tema</button>
        </form>

        @if (! empty($zipThemes))
            <ul class="mt-4 divide-y divide-border border-t border-border text-sm">
                @foreach ($zipThemes as $folder => $info)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="min-w-0 text-gray-700">
                            <span class="font-medium">{{ $info['name'] }}</span>
                            <span class="text-xs text-gray-500">· folder {{ $folder }} · v{{ $info['version'] }}</span>
                        </span>
                        @if (in_array($folder, $registeredFolders ?? [], true))
                            <span class="shrink-0 text-xs text-emerald-700">terdaftar sebagai template</span>
                        @else
                            <form method="POST" action="{{ route('admin.templates.theme-destroy', $folder) }}"
                                  onsubmit="return confirm('Hapus tema {{ $folder }} beserta backup-nya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Hapus tema</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.templates.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @include('admin.partials.template-fields')
        @include('admin.partials.schema-editor')
        <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan Template</button>
    </form>
</x-admin-layout>
