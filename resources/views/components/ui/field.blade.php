@props(['name', 'label', 'hint' => null, 'optional' => false, 'type' => 'text'])

<div {{ $attributes->class('flex flex-col gap-1.5') }}>
    <label for="{{ $name }}" class="font-medium">
        {{ $label }}
        @if ($optional && $type !== 'search')
            <span class="font-normal text-ink-muted">({{ __('common.optional') }})</span>
        @endif
    </label>
    @if ($hint)
        <p id="{{ $name }}-hint" class="text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    {{ $slot }}
    @error($name)
        <p id="{{ $name }}-error" class="flex items-start gap-1.5 text-sm font-medium text-danger-ink">
            <x-ui.icon name="danger" /> {{ $message }}
        </p>
    @enderror
</div>
