<x-layouts.auth :title="__('auth.verify.title')" :intro="__('auth.verify.intro', ['email' => auth()->user()->email])">
    <p class="text-ink-muted">{{ __('auth.verify.help') }}</p>
    <form method="POST" action="{{ route('verification.send') }}" class="flex flex-col">
        @csrf
        <x-ui.button type="submit">{{ __('auth.verify.submit') }}</x-ui.button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="min-h-11 text-primary underline">{{ __('auth.logout') }}</button>
    </form>
</x-layouts.auth>
