@props(['name', 'label', 'options', 'selected' => null, 'all'])

{{-- A filter above a list. The first choice means no filter, so it is not marked as optional. --}}
<div class="flex min-w-40 flex-1 flex-col gap-1.5 sm:max-w-60">
    <label for="{{ $name }}" class="font-medium">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class('min-h-11 w-full rounded-control border border-line-strong bg-surface px-3 text-base') }}>
        <option value="">{{ $all }}</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected($selected !== null && (string) $selected === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</div>
