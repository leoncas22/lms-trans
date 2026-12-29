@props(['code'])

<x-layouts.base :title="__('errors.'.$code.'.title')">
    <main id="content" tabindex="-1" class="mx-auto flex min-h-dvh max-w-xl flex-col items-start justify-center gap-4 px-4 py-8 outline-none">
        <p class="font-semibold text-ink-muted tabular-nums">{{ $code }}</p>
        <h1 class="text-[1.75rem] leading-9 font-semibold">{{ __('errors.'.$code.'.title') }}</h1>
        <p class="text-ink-muted">{{ $slot->isEmpty() ? __('errors.'.$code.'.text') : $slot }}</p>
        <x-ui.button :href="$code === '419' ? url()->previous('/') : url('/')" class="mt-2">{{ $code === '419' ? __('errors.reload') : __('errors.back_home') }}</x-ui.button>
    </main>
</x-layouts.base>
