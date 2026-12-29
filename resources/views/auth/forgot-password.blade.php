<x-layouts.auth :title="__('auth.forgot.title')" :intro="__('auth.forgot.intro')">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf
        <x-ui.input name="email" type="email" :label="__('auth.fields.email')" autocomplete="username" autofocus />
        <x-ui.button type="submit">{{ __('auth.forgot.submit') }}</x-ui.button>
    </form>
    <a href="{{ route('login') }}" class="flex min-h-11 items-center self-start text-primary underline">{{ __('auth.forgot.back') }}</a>
</x-layouts.auth>
