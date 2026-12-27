@props(['status' => null])

@php
    $palette = [
        'pending' => 'bg-amber-100 text-amber-800 ring-amber-600/20',
        'waiting_verification' => 'bg-sky-100 text-sky-800 ring-sky-600/20',
        'in_progress' => 'bg-indigo-100 text-indigo-800 ring-indigo-600/20',
        'review' => 'bg-purple-100 text-purple-800 ring-purple-600/20',
        'active' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'published' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'done' => 'bg-emerald-100 text-emerald-800 ring-emerald-600/20',
        'draft' => 'bg-gray-100 text-gray-600 ring-gray-500/20',
        'todo' => 'bg-gray-100 text-gray-600 ring-gray-500/20',
        'expired' => 'bg-gray-200 text-gray-600 ring-gray-500/20',
        'cancelled' => 'bg-red-100 text-red-700 ring-red-600/20',
    ];

    $classes = $palette[$status] ?? 'bg-gray-100 text-gray-600 ring-gray-500/20';
    $label = $status ? ucwords(str_replace('_', ' ', $status)) : '—';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$classes}"]) }}>
    {{ $label }}
</span>
