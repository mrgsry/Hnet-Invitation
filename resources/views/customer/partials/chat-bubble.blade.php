@php
    $mine = $role === 'customer';
    $meta = match ($role) {
        'bot' => 'Asisten',
        'admin' => 'Admin · '.($author ?: 'Tim'),
        default => 'Anda',
    };
@endphp

<div class="{{ $mine ? 'self-end bg-brand text-paper rounded-br-sm' : 'self-start bg-white border border-border text-gray-700 rounded-bl-sm' }} max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm">
    <p class="text-[11px] font-semibold {{ $mine ? 'text-paper/75' : ($role === 'admin' ? 'text-emerald-600' : 'text-brand') }}">{{ $meta }}</p>
    <p class="mt-0.5 whitespace-pre-line break-words">{{ $body }}</p>
    <p class="mt-1 text-right text-[10px] {{ $mine ? 'text-paper/70' : 'text-gray-400' }}">{{ $time }}</p>
</div>