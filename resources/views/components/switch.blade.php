@props(['name', 'label' => null, 'checked' => false])

<label class="flex items-center gap-3">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        @checked(old($name, $checked))
        class="size-5 rounded border-border text-brand focus:ring-brand/30"
    >
    @if ($label)
        <span class="text-sm font-medium text-ink">{{ $label }}</span>
    @endif
    @error($name)
        <span class="text-xs text-red-600">{{ $message }}</span>
    @enderror
</label>
