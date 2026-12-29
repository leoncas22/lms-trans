@props(['name', 'label', 'type' => 'text', 'hint' => null, 'optional' => false, 'value' => null, 'fieldClass' => ''])

@php
    $describedBy = trim(($hint ? "{$name}-hint " : '').($errors->has($name) ? "{$name}-error" : ''));
    $isPassword = $type === 'password';
@endphp

<x-ui.field :$name :$label :$hint :$optional :$type :class="$fieldClass">
    <div class="relative">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @unless ($isPassword || $attributes->whereStartsWith('wire:model')->isNotEmpty()) value="{{ old($name, $value) }}" @endunless
            @unless ($optional) required @endunless
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @error($name) aria-invalid="true" @enderror
            {{ $attributes->class(['min-h-11 w-full rounded-control border bg-surface px-3 py-2 text-base', 'border-danger' => $errors->has($name), 'border-line-strong' => ! $errors->has($name), 'pr-12' => $isPassword]) }}
        />
        @if ($isPassword)
            <button type="button" data-password-toggle aria-controls="{{ $name }}" aria-pressed="false" aria-label="{{ __('auth.fields.show_password') }}" data-label-show="{{ __('auth.fields.show_password') }}" data-label-hide="{{ __('auth.fields.hide_password') }}" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-control text-ink-muted hover:text-ink">
                <x-ui.icon name="eye" data-icon />
                <x-ui.icon name="eye-slash" data-icon class="hidden" />
            </button>
        @endif
    </div>
</x-ui.field>
