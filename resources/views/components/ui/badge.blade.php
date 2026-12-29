@props(['tone' => 'neutral'])

@php
    $classes = match ($tone) {
        'success' => 'bg-success-soft text-success-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'info' => 'bg-info-soft text-info-ink',
        'neutral' => 'bg-neutral-soft text-neutral-ink',
    };
@endphp

<span {{ $attributes->class("inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap {$classes}") }}>{{ $slot }}</span>
