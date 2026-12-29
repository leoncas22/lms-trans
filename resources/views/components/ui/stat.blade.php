@props(['label', 'number', 'href' => null])

<div {{ $attributes->class('relative flex flex-col rounded-card border border-line bg-surface p-4 sm:p-6') }}>
    <dt class="text-ink-muted">
        @if ($href)
            <a href="{{ $href }}" class="text-primary underline after:absolute after:inset-0">{{ $label }}</a>
        @else
            {{ $label }}
        @endif
    </dt>
    <dd class="text-[1.75rem] leading-9 font-semibold tabular-nums">{{ number_format($number, 0, '', app()->isLocale('id') ? '.' : ',') }}</dd>
</div>
