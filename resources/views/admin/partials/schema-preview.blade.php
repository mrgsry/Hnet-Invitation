@php
    $types = [
        'text' => 'Teks', 'textarea' => 'Teks Panjang', 'select' => 'Pilihan', 'switch' => 'Sakelar',
        'url' => 'URL', 'time' => 'Jam', 'agenda' => 'Susunan Acara', 'features' => 'Flag Fitur',
        'gallery' => 'Galeri', 'audio' => 'Musik',
    ];
@endphp

<p class="text-xs text-gray-500">Pratinjau struktural — versi interaktif penuh diberikan ke customer di editor undangan.</p>

<div class="space-y-4">
    @forelse ($groups as $group)
        <fieldset class="rounded-xl border border-border bg-white p-4">
            <legend class="px-1 text-sm font-semibold text-brand">{{ $group['label'] }}</legend>
            <dl class="space-y-2">
                @foreach ($group['fields'] as $field)
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <dt class="text-gray-700">{{ $field['label'] }}</dt>
                        <dd class="text-xs text-gray-400">
                            {{ $types[$field['type']] ?? $field['type'] }}
                            {{ ! empty($field['required']) ? '· wajib' : '' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </fieldset>
    @empty
        <p class="text-sm text-gray-500">Schema kosong — tema akan memakai schema bawaan (fallback aman, docs/04 §3).</p>
    @endforelse
</div>
