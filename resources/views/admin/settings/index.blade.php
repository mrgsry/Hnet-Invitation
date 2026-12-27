<x-admin-layout>
    @section('title', 'Pengaturan')

    <h1 class="mb-6 text-xl font-bold text-gray-800 sm:text-2xl">Pengaturan Situs</h1>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        @foreach ($groups as $groupKey => $group)
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm" aria-labelledby="grp-{{ $groupKey }}">
                <h2 id="grp-{{ $groupKey }}" class="font-semibold text-gray-800">{{ $group['label'] }}</h2>

                <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="group" value="{{ $groupKey }}">

                    @foreach ($group['fields'] as $field)
                        @php $val = $values[$field['key']] ?? ''; @endphp

                        @if ($field['type'] === 'textarea')
                            <div>
                                <label for="set-{{ md5($field['key']) }}" class="block text-sm font-medium text-gray-700">{{ $field['label'] }}</label>
                                <textarea id="set-{{ md5($field['key']) }}" name="values[{{ $field['key'] }}]" rows="3"
                                          class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ $val }}</textarea>
                                @error('values.'.$field['key'])<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @else
                            <div>
                                <label for="set-{{ md5($field['key']) }}" class="block text-sm font-medium text-gray-700">{{ $field['label'] }}</label>
                                <input id="set-{{ md5($field['key']) }}"
                                       type="{{ $field['type'] === 'number' ? 'number' : 'text' }}"
                                       name="values[{{ $field['key'] }}]" value="{{ $val }}"
                                       @if ($field['type'] === 'number') min="0" @endif
                                       class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                                @error('values.'.$field['key'])<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endif
                    @endforeach

                    <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">
                        Simpan Grup
                    </button>
                </form>
            </section>
        @endforeach
    </div>
</x-admin-layout>
