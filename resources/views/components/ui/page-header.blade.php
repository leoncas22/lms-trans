@props(['title', 'intro' => null])

<header class="flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-[1.75rem] leading-9 font-semibold break-words">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-1 max-w-[70ch] text-ink-muted">{{ $intro }}</p>
        @endif
    </div>
    {{ $slot }}
</header>
