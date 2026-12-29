@props(['tone' => 'info'])

@php
    [$classes, $icon] = match ($tone) {
        'success' => ['border-success-ink bg-success-soft text-success-ink', 'check'],
        'warning' => ['border-warning-ink bg-warning-soft text-warning-ink', 'warning'],
        'danger' => ['border-danger-ink bg-danger-soft text-danger-ink', 'danger'],
        'info' => ['border-info-ink bg-info-soft text-info-ink', 'info'],
    };
@endphp

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class("flex items-start gap-3 rounded-card border p-4 {$classes}") }}>
    <x-ui.icon :name="$icon" class="mt-0.5" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
