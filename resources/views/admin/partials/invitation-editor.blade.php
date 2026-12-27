@props(['action', 'invitation', 'groups', 'tall' => false, 'topView' => null])

@php
    $oldFields = old('fields', []);
    $oldAgenda = old('agenda', []);

    // Form mengirim agenda row-oriented (agenda[0][time]…). Bentuk lama
    // column-map agenda[time][] (build sebelumnya) di-zip jadi daftar baris
    // agar nilai gagal-validasi tetap terisi ulang.
    if (isset($oldAgenda['time']) && is_array($oldAgenda['time'])) {
        $oldAgenda = collect($oldAgenda['time'])
            ->map(fn ($time, $i): array => ['time' => $time, 'title' => $oldAgenda['title'][$i] ?? ''])
            ->all();
    }
@endphp

{{-- Satu card untuk seluruh input (docs/04 editor). tall=true: tinggi card
     mengikuti viewport dan isi bergulir DI DALAM card; tombol simpan tetap
     terlihat di footer. topView: partial opsional (mis. nav bagian customer)
     yang dirender di awal area scroll. --}}
<form method="POST" action="{{ $action }}" id="invitation-data-form" aria-label="Editor data undangan"
      class="flex flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-sm {{ $tall ? 'xl:h-[calc(100vh-8rem)]' : '' }}">
    @csrf
    @method('PUT')

    <div class="min-h-0 flex-1 overflow-y-auto p-5">
        @if ($topView)
            @include($topView)
        @endif

        @forelse ($groups as $group)
            <section id="grup-{{ $loop->iteration }}"
                     class="border-b border-border/70 py-6 first:pt-0 last:border-b-0 last:pb-0 scroll-mt-2">
                <h3 class="text-sm font-semibold text-brand">{{ $group['label'] }}</h3>

                <div class="mt-4 space-y-4">
                @foreach ($group['fields'] as $field)
                    @php
                        $key = $field['key'];
                        $type = $field['type'] ?? 'text';
                        $current = \App\Services\InvitationSchema::valueOf(
                            $invitation->template, $invitation, $key
                        );
                        $value = $oldFields[$key] ?? (in_array($type, ['agenda', 'features', 'gallery', 'audio']) ? null : $current);
                        $placeholder = \App\Services\InvitationSchema::placeholderFor($field);
                        $inputType = match ($type) {
                            'url' => 'url',
                            'time' => 'time',
                            'date' => 'date',
                            'datetime-local' => 'datetime-local',
                            default => 'text',
                        };
                    @endphp

                    @if (in_array($type, ['gallery', 'audio']))
                        {{-- Upload galeri/musik ditangani modul galeri customer (Fase 5) — docs/02 §9 extras --}}
                        <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-500">
                            «{{ $field['label'] }}» diatur di bagian galeri/musik (modul terpisah).
                        </p>
                    @elseif ($type === 'features')
                        <fieldset>
                            <legend class="mb-2 text-sm font-medium text-gray-700">{{ $field['label'] }}</legend>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                @foreach (\App\Services\InvitationSchema::FEATURE_KEYS as $featureKey => $featureLabel)
                                    @php $on = old("features.{$featureKey}") ?? (($invitation->features ?? [])[$featureKey] ?? false); @endphp
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="hidden" name="features[{{ $featureKey }}]" value="0">
                                        <input type="checkbox" name="features[{{ $featureKey }}]" value="1" {{ $on ? 'checked' : '' }}
                                               class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                                        {{ $featureLabel }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @elseif ($type === 'agenda')
                        <fieldset>
                            <legend class="mb-2 text-sm font-medium text-gray-700">{{ $field['label'] }}</legend>
                            <div class="space-y-2" id="agenda-rows">
                                @php $rows = filled($oldAgenda) ? $oldAgenda : (filled($current) ? $current : [['time' => '', 'title' => '']]); @endphp
                                @foreach ($rows as $row)
                                    <div class="flex items-center gap-2 agenda-row" data-index="{{ $loop->index }}">
                                        <input type="text" name="agenda[{{ $loop->index }}][time]" value="{{ $row['time'] ?? '' }}" placeholder="07.00"
                                               class="w-28 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Jam acara">
                                        <input type="text" name="agenda[{{ $loop->index }}][title]" value="{{ $row['title'] ?? '' }}" placeholder="Kegiatan"
                                               class="flex-1 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Kegiatan">
                                        <button type="button" data-agenda-remove
                                                class="shrink-0 rounded-lg border border-border px-2.5 py-2 text-xs text-gray-500 hover:bg-gray-50"
                                                aria-label="Hapus baris susunan acara">✕</button>
                                    </div>
                                @endforeach
                            </div>

                            <div class="agenda-actions mt-3">
                                <button type="button" id="agenda-add-row"
                                        class="rounded-lg border border-border bg-white px-3 py-2 text-sm font-medium text-brand hover:bg-brand-soft"
                                        aria-label="Tambah baris susunan acara">+ Tambah Baris</button>
                            </div>
                            <p class="mt-1 text-xs text-gray-400">Minimal satu baris; baris kosong otomatis dibuang saat disimpan.</p>

                            {{-- Cetak baris untuk tombol "+ Tambah Baris" (nama input row-oriented, kontrak server). --}}
                            <template id="agenda-row-template">
                                <div class="flex items-center gap-2 agenda-row" data-index="__INDEX__">
                                    <input type="text" name="agenda[__INDEX__][time]" value="" placeholder="07.00"
                                           class="w-28 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Jam acara">
                                    <input type="text" name="agenda[__INDEX__][title]" value="" placeholder="Kegiatan"
                                           class="flex-1 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Kegiatan">
                                    <button type="button" data-agenda-remove
                                            class="shrink-0 rounded-lg border border-border px-2.5 py-2 text-xs text-gray-500 hover:bg-gray-50"
                                            aria-label="Hapus baris susunan acara">✕</button>
                                </div>
                            </template>

                            <script>
                                (function () {
                                    var container = document.getElementById('agenda-rows');
                                    var add = document.getElementById('agenda-add-row');
                                    var template = document.getElementById('agenda-row-template');
                                    if (!container || !add || !template || container.dataset.agendaBound) return;
                                    container.dataset.agendaBound = '1';

                                    function rows() { return container.querySelectorAll('.agenda-row'); }

                                    // Minimal satu baris: tombol hapus disembunyikan saat tinggal satu.
                                    function refreshRemove() {
                                        var list = rows();
                                        list.forEach(function (row) {
                                            var button = row.querySelector('[data-agenda-remove]');
                                            if (button) button.classList.toggle('hidden', list.length < 2);
                                        });
                                    }

                                    add.addEventListener('click', function () {
                                        var next = 0;
                                        rows().forEach(function (row) {
                                            next = Math.max(next, Number(row.dataset.index) + 1);
                                        });

                                        var fragment = template.content.cloneNode(true);
                                        var row = fragment.querySelector('.agenda-row');
                                        row.dataset.index = String(next);
                                        row.querySelectorAll('input').forEach(function (input) {
                                            input.name = input.name.replace('__INDEX__', String(next));
                                        });
                                        container.querySelector('.agenda-actions').before(fragment);

                                        refreshRemove();
                                        row.querySelector('input').focus();
                                    });

                                    container.addEventListener('click', function (event) {
                                        var button = event.target.closest('[data-agenda-remove]');
                                        if (!button || rows().length < 2) return;
                                        button.closest('.agenda-row').remove();
                                        refreshRemove();
                                    });

                                    refreshRemove();
                                })();
                            </script>
                        </fieldset>
                    @elseif ($type === 'textarea')
                        <div>
                            <label for="f-{{ md5($key) }}" class="block text-sm font-medium text-gray-700">{{ $field['label'] }}</label>
                            <textarea id="f-{{ md5($key) }}" name="fields[{{ $key }}]" rows="4" maxlength="5000"
                                      @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ $value }}</textarea>
                            @if (filled($field['help'] ?? null))<p class="mt-1 text-xs text-gray-400">{{ $field['help'] }}</p>@endif
                        </div>
                    @elseif ($type === 'select')
                        <div>
                            <label for="f-{{ md5($key) }}" class="block text-sm font-medium text-gray-700">{{ $field['label'] }}</label>
                            <select id="f-{{ md5($key) }}" name="fields[{{ $key }}]"
                                    class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                                @foreach (($field['options'] ?? []) as $option)
                                    <option value="{{ $option }}" {{ (string) $value === (string) $option ? 'selected' : '' }}>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif ($type === 'switch')
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="hidden" name="fields[{{ $key }}]" value="0">
                            <input type="checkbox" name="fields[{{ $key }}]" value="1" {{ $value ? 'checked' : '' }}
                                   class="h-4 w-4 rounded border-border text-brand focus:ring-brand/30">
                            {{ $field['label'] }}
                        </label>
                    @else
                        <div>
                            <label for="f-{{ md5($key) }}" class="block text-sm font-medium text-gray-700">
                                {{ $field['label'] }} @if (! empty($field['required']))<span class="text-red-500">*</span>@endif
                            </label>
                            <input id="f-{{ md5($key) }}"
                                   type="{{ $inputType }}"
                                   name="fields[{{ $key }}]" value="{{ $value }}" maxlength="{{ $field['max'] ?? 200 }}"
                                   @if (! empty($field['required'])) required @endif
                                   @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                                   class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                            @if (filled($field['help'] ?? null))<p class="mt-1 text-xs text-gray-400">{{ $field['help'] }}</p>@endif
                        </div>
                    @endif
                @endforeach
                </div>
            </section>
        @empty
            <x-empty-state title="Template belum punya schema editor" description="Tambahkan settings_schema di halaman template."/>
        @endforelse
    </div>

    <div class="border-t border-border bg-gray-50 px-5 py-3">
        <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">
            Simpan Data Undangan
        </button>
    </div>
</form>
