<x-layouts.auth :title="__('auth.login.title')" :intro="__('auth.login.intro')">
    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
        @csrf
        <x-ui.input name="email" type="email" :label="__('auth.fields.email')" autocomplete="username" autofocus />
        <x-ui.input name="password" type="password" :label="__('auth.fields.password')" autocomplete="current-password" />
        <a href="{{ route('password.request') }}" class="flex min-h-11 items-center self-start text-primary underline">{{ __('auth.login.forgot') }}</a>
        <x-ui.button type="submit">{{ __('auth.login.submit') }}</x-ui.button>
    </form>
    <p class="text-sm text-ink-muted">{{ __('auth.login.no_account') }}</p>
</x-layouts.auth>
