<x-layouts.auth :title="__('auth.reset.title')" :intro="__('auth.reset.intro')">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}" />
        <x-ui.input name="email" type="email" :label="__('auth.fields.email')" :value="$request->query('email')" autocomplete="username" />
        <x-ui.input name="password" type="password" :label="__('auth.fields.new_password')" :hint="__('auth.fields.password_hint')" autocomplete="new-password" minlength="12" maxlength="72" />
        <x-ui.input name="password_confirmation" type="password" :label="__('auth.fields.password_confirmation')" autocomplete="new-password" />
        <x-ui.button type="submit">{{ __('auth.reset.submit') }}</x-ui.button>
    </form>
    @error('email')
        <a href="{{ route('password.request') }}" class="flex min-h-11 items-center self-start text-primary underline">{{ __('auth.reset.request_new') }}</a>
    @enderror
</x-layouts.auth>
