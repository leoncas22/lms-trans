@props(['name', 'label', 'options', 'selected' => null, 'placeholder' => null, 'hint' => null, 'optional' => false, 'fieldClass' => ''])

@php
    $describedBy = trim(($hint ? "{$name}-hint " : '').($errors->has($name) ? "{$name}-error" : ''));
    $isLive = $attributes->whereStartsWith('wire:model')->isNotEmpty();
    $current = (string) old($name, $selected);
@endphp

<x-ui.field :$name :$label :$hint :$optional :class="$fieldClass">
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @unless ($optional) required @endunless
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->class(['min-h-11 w-full rounded-control border bg-surface px-3 text-base', 'border-danger' => $errors->has($name), 'border-line-strong' => ! $errors->has($name)]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected(! $isLive && $current === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</x-ui.field>
