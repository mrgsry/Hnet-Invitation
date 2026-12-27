@props(['action', 'invitation', 'groups'])

@php
    $oldFields = old('fields', []);
    $oldAgenda = old('agenda', []);
@endphp

<form method="POST" action="{{ $action }}" id="invitation-data-form" class="space-y-6" aria-label="Editor data undangan">
    @csrf

    @forelse ($groups as $group)
        <fieldset class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <legend class="px-2 text-sm font-semibold text-brand">{{ $group['label'] }}</legend>

            <div class="space-y-4">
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
        </fieldset>
    @empty
        <x-empty-state title="Template belum punya schema editor" description="Tambahkan settings_schema di halaman template."/>
    @endforelse

    <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">
        Simpan Data Undangan
    </button>
</form>
