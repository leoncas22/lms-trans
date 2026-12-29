@props(['variant' => 'primary', 'type' => 'button', 'href' => null, 'loading' => null])

@php
    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-control px-4 py-2 text-base font-semibold transition-colors duration-150 disabled:opacity-60 '
        .match ($variant) {
            'primary' => 'bg-primary text-surface hover:bg-primary-strong',
            'danger' => 'bg-danger text-surface hover:bg-danger-ink',
            'secondary' => 'border border-line-strong bg-surface text-ink hover:bg-subtle',
            'quiet' => 'text-primary hover:bg-subtle',
        };
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }} @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif>
        @if ($type === 'submit' || $loading)
            <svg data-spinner @if ($loading) wire:loading.delay.class.remove="hidden" wire:target="{{ $loading }}" @endif class="hidden size-4 animate-spin" aria-hidden="true" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.4 0 0 5.4 0 12h4Z" />
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
