<x-layouts.auth :title="__('auth.confirm.title')" :intro="__('auth.confirm.intro')">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
        @csrf
        <input type="text" name="username" value="{{ auth()->user()->email }}" autocomplete="username" hidden />
        <x-ui.input name="password" type="password" :label="__('auth.fields.password')" autocomplete="current-password" autofocus />
        <x-ui.button type="submit">{{ __('auth.confirm.submit') }}</x-ui.button>
    </form>
    <a href="{{ route('home') }}" class="flex min-h-11 items-center self-start text-primary underline">{{ __('common.cancel') }}</a>
</x-layouts.auth>
