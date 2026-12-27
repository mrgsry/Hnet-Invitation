@props(['name', 'label' => null, 'options' => [], 'selected' => null])

<label class="block">
    @if ($label)
        <span class="mb-1 block text-sm font-medium text-ink">{{ $label }}</span>
    @endif
    <select
        name="{{ $name }}"
        {{ $attributes->merge(['class' => 'w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-ink shadow-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30']) }}
    >
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($name, $selected) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</label>
