@php
    $mine = $role === 'admin';
    $meta = match ($role) {
        'bot' => 'Asisten',
        'admin' => 'Anda',
        default => $author ?: 'Customer',
    };
@endphp

<div class="{{ $mine ? 'self-end bg-emerald-600 text-white rounded-br-sm' : 'self-start bg-white border border-border text-gray-700 rounded-bl-sm' }} max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm">
    <p class="text-[11px] font-semibold {{ $mine ? 'text-emerald-100' : ($role === 'bot' ? 'text-brand' : 'text-gray-500') }}">{{ $meta }}</p>
    <p class="mt-0.5 whitespace-pre-line break-words">{{ $body }}</p>
    <p class="mt-1 text-right text-[10px] {{ $mine ? 'text-emerald-100/80' : 'text-gray-400' }}">{{ $time }}</p>
</div>