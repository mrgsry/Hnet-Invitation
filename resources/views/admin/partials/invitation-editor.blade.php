@props(['action', 'invitation', 'groups', 'tall' => false, 'topView' => null])

@php
    $oldFields = old('fields', []);
    $oldAgenda = old('agenda', []);
@endphp

{{-- Satu card untuk seluruh input (docs/04 editor). tall=true: tinggi card
     mengikuti viewport dan isi bergulir DI DALAM card; tombol simpan tetap
     terlihat di footer. topView: partial opsional (mis. nav bagian customer)
     yang dirender di awal area scroll. --}}
<form method="POST" action="{{ $action }}" id="invitation-data-form" aria-label="Editor data undangan"
      class="flex flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-sm {{ $tall ? 'xl:h-[calc(100vh-8rem)]' : '' }}">
    @csrf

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
                                @php $rows = $oldAgenda ?: ($current ?: [['time' => '', 'title' => '']]); @endphp
                                @foreach ($rows as $row)
                                    <div class="flex gap-2">
                                        <input type="text" name="agenda[time][]" value="{{ $row['time'] ?? '' }}" placeholder="07.00"
                                               class="w-28 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Jam acara">
                                        <input type="text" name="agenda[title][]" value="{{ $row['title'] ?? '' }}" placeholder="Kegiatan"
                                               class="flex-1 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" aria-label="Kegiatan">
                                    </div>
                                @endforeach
                                <div class="flex gap-2 opacity-60">
                                    <input type="text" name="agenda[time][]" value="" placeholder="07.00"
                                           class="w-28 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none" aria-label="Jam acara (baris baru)">
                                    <input type="text" name="agenda[title][]" value="" placeholder="Kegiatan"
                                           class="flex-1 rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none" aria-label="Kegiatan (baris baru)">
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-gray-400">Baris kosong otomatis dibuang saat disimpan.</p>
                        </fieldset>
                    @elseif ($type === 'textarea')
                        <div>
                            <label for="f-{{ md5($key) }}" class="block text-sm font-medium text-gray-700">{{ $field['label'] }}</label>
                            <textarea id="f-{{ md5($key) }}" name="fields[{{ $key }}]" rows="4" maxlength="5000"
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
