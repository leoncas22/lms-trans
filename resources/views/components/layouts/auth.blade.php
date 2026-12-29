@props(['title', 'intro' => null])

<x-layouts.base :$title>
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>
    <div class="grid min-h-dvh lg:grid-cols-[minmax(20rem,2fr)_3fr]">
        <aside class="hidden flex-col justify-between bg-sidebar p-12 text-sidebar-ink lg:flex">
            <p class="text-xl font-semibold text-surface">{{ config('app.name') }}</p>
            <div>
                <p class="max-w-[18ch] text-[2rem] leading-10 font-semibold text-balance text-surface">{{ __('auth.panel.title') }}</p>
                <p class="mt-4 max-w-[44ch]">{{ __('auth.panel.text') }}</p>
            </div>
        </aside>
        <div class="flex min-w-0 flex-col px-4 py-4 sm:px-8">
            <div class="flex items-center justify-between gap-4 lg:justify-end">
                <p class="font-semibold lg:hidden">{{ config('app.name') }}</p>
                <x-ui.language-switcher />
            </div>
            <main id="content" tabindex="-1" class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center gap-6 py-8 outline-none">
                <div>
                    <h1 class="text-[1.75rem] leading-9 font-semibold">{{ $title }}</h1>
                    @if ($intro)
                        <p class="mt-2 break-words text-ink-muted">{{ $intro }}</p>
                    @endif
                </div>
                <x-ui.flash />
                <x-ui.error-summary />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
