@php
    $schemaValue = old('settings_schema', isset($template)
        ? json_encode($template->settings_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        : '');
@endphp

<div class="rounded-2xl border border-border bg-white p-6 shadow-sm" x-data="{ previewLoading: false, previewHtml: '' }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold text-gray-800">Editor Settings Schema</h2>
        <button type="button"
                class="rounded-lg border border-brand px-3 py-1.5 text-sm font-medium text-brand hover:bg-brand/5 disabled:opacity-50"
                x-data
                @click="
                    previewLoading = true;
                    const body = new FormData();
                    body.append('settings_schema', document.getElementById('settings_schema').value);
                    fetch('{{ route('admin.templates.schema-preview') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body })
                        .then(r => r.text())
                        .then(html => { previewHtml = html; previewLoading = false; })
                        .catch(() => { previewHtml = '<p class=&quot;text-sm text-red-600&quot;>Gagal memuat pratinjau.</p>'; previewLoading = false; });
                "
                x-text="previewLoading ? 'Memuat…' : 'Uji Render Schema'">
            Uji Render Schema
        </button>
    </div>

    <p class="mt-1 text-xs text-gray-500">
        JSON struktur <code class="rounded bg-gray-100 px-1">{"groups":[{"id":"…","label":"…","fields":[{"key":"…","label":"…","type":"text"}]}]}</code>.
        Kosong = pakai schema bawaan tema.
    </p>

    <textarea id="settings_schema" name="settings_schema" rows="14" spellcheck="false"
              class="mt-3 block w-full rounded-lg border border-border px-3 py-2 font-mono text-xs leading-relaxed focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
              placeholder='{"groups":[{"id":"anak","label":"Data Anak","fields":[{"key":"child.name","label":"Nama Anak","type":"text"}]}]}'
              aria-describedby="schema-help">{{ $schemaValue }}</textarea>
    <span id="schema-help" class="mt-1 block text-xs text-gray-400">Tipe field: text, textarea, select, switch, url, time, agenda, features, gallery, audio.</span>
    @error('settings_schema')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror

    <div x-show="previewHtml" class="mt-4" aria-live="polite">
        <h3 class="mb-2 text-sm font-semibold text-gray-700">Pratinjau Form Editor (read-only)</h3>
        <div class="rounded-xl border border-dashed border-border bg-gray-50 p-4" x-html="previewHtml"></div>
    </div>
</div>
