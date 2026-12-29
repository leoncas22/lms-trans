@props(['name', 'label', 'hint' => null, 'optional' => false, 'value' => null])

@php($describedBy = trim(($hint ? "{$name}-hint " : '').($errors->has($name) ? "{$name}-error" : '')))

<x-ui.field :$name :$label :$hint :$optional>
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        @unless ($optional) required @endunless
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['rows' => 3])->class(['w-full rounded-control border bg-surface px-3 py-2 text-base', 'border-danger' => $errors->has($name), 'border-line-strong' => ! $errors->has($name)]) }}
    >{{ old($name, $value) }}</textarea>
</x-ui.field>
