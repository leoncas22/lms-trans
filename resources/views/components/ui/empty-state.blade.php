@props(['title', 'text' => null])

<x-ui.card class="flex flex-col items-start gap-2">
    <p class="font-semibold">{{ $title }}</p>
    @if ($text)
        <p class="max-w-[70ch] text-ink-muted">{{ $text }}</p>
    @endif
    {{ $slot }}
</x-ui.card>
