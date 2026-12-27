@props(['name', 'label' => null, 'rows' => 3, 'value' => null])

<label class="block">
    @if ($label)
        <span class="mb-1 block text-sm font-medium text-ink">{{ $label }}</span>
    @endif
    <textarea
        name="{{ $name }}"
        rows="{{ $rows }}"
        {{ $attributes->merge(['class' => 'w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-ink shadow-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30']) }}
    >{{ old($name, $value) }}</textarea>
    @error($name)
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</label>
