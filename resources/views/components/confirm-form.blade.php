@props([
    'action',
    'label',
    'method' => 'POST',
    'title' => 'Konfirmasi aksi',
    'description' => 'Aksi ini akan langsung diterapkan.',
    'confirmLabel' => 'Ya, lanjutkan',
    'variant' => 'primary',
])

@php
    $dialogId = 'confirm-'.\Illuminate\Support\Str::uuid();

    $variants = [
        'primary' => 'bg-brand hover:bg-brand-dark text-paper',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white',
        'secondary' => 'bg-white border border-border text-gray-700 hover:bg-gray-50',
    ];

    $buttonVariants = [
        'primary' => 'bg-brand hover:bg-brand-dark text-paper',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white',
        'secondary' => 'bg-white border border-border text-gray-700 hover:bg-gray-50',
    ];
@endphp

<form method="POST" action="{{ $action }}" id="{{ $dialogId }}-form" class="inline-block">
    @csrf
    @method($method)

    {{ $slot }}

    <button type="button"
            onclick="document.getElementById('{{ $dialogId }}').showModal()"
            class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ $buttonVariants[$variant] }}">
        {{ $label }}
    </button>

    <dialog id="{{ $dialogId }}"
            class="w-[min(92vw,28rem)] rounded-2xl p-0 backdrop:bg-black/50"
            onclick="if (event.target === this) this.close()">
        <div class="p-6">
            <h3 class="text-base font-semibold text-gray-800">{{ $title }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $description }}</p>
            <div class="mt-6 flex justify-end gap-3">
                <form method="dialog">
                    <button class="rounded-lg border border-border px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">
                        Batal
                    </button>
                </form>
                <button type="submit" form="{{ $dialogId }}-form"
                        class="rounded-lg px-4 py-2 text-sm font-semibold text-white transition {{ $variants[$variant] }}">
                    {{ $confirmLabel }}
                </button>
            </div>
        </div>
    </dialog>
</form>
