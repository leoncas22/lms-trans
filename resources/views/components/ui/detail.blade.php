@props(['label'])

<div {{ $attributes }}>
    <dt class="text-sm text-ink-muted">{{ $label }}</dt>
    <dd class="break-words">{{ $slot }}</dd>
</div>
