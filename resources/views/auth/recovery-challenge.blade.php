<x-layouts.auth :title="__('auth.recovery.title')" :intro="__('auth.recovery.intro')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-5">
        @csrf
        <x-ui.input name="recovery_code" :label="__('auth.fields.recovery_code')" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="50" autofocus />
        <x-ui.button type="submit">{{ __('auth.recovery.submit') }}</x-ui.button>
    </form>
    <a href="{{ route('two-factor.login') }}" class="flex min-h-11 items-center self-start text-primary underline">{{ __('auth.recovery.use_code') }}</a>
</x-layouts.auth>
