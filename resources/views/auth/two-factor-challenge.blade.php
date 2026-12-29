<x-layouts.auth :title="__('auth.challenge.title')" :intro="__('auth.challenge.intro')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-5">
        @csrf
        <x-ui.input name="code" :label="__('auth.fields.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="10" autofocus class="tabular-nums tracking-widest" />
        <x-ui.button type="submit">{{ __('auth.challenge.submit') }}</x-ui.button>
    </form>
    <div class="flex flex-wrap gap-x-6">
        <a href="{{ route('two-factor.recovery') }}" class="flex min-h-11 items-center text-primary underline">{{ __('auth.challenge.use_recovery') }}</a>
        <a href="{{ route('login') }}" class="flex min-h-11 items-center text-primary underline">{{ __('auth.challenge.back') }}</a>
    </div>
</x-layouts.auth>
