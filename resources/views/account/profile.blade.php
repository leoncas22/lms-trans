<x-layouts.app :title="__('account.profile.title')">
    <x-ui.page-header :title="__('account.profile.title')" :intro="__('account.profile.intro')" />
    <x-ui.error-summary />
    <x-ui.card class="flex w-full max-w-2xl flex-col gap-5">
        <h2 class="text-xl leading-7 font-semibold">{{ __('account.profile.name_title') }}</h2>
        <form method="POST" action="{{ route('account.profile.update') }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            <x-ui.input name="name" :value="$user->name" :label="__('account.profile.name')" autocomplete="name" maxlength="255" />
            <x-ui.button type="submit" class="self-start">{{ __('common.save') }}</x-ui.button>
        </form>
    </x-ui.card>
    <x-ui.card class="flex w-full max-w-2xl flex-col gap-5">
        <div>
            <h2 class="text-xl leading-7 font-semibold">{{ __('account.email.title') }}</h2>
            <p class="mt-1 break-words">{{ __('account.email.current', ['email' => $user->email]) }}</p>
            <p class="mt-1 text-ink-muted">{{ __('account.email.intro') }}</p>
        </div>
        @include('partials.mail-notice')
        @if ($user->pending_email)
            <x-ui.alert tone="info">
                <p class="break-words">{{ __('account.email.pending', ['email' => $user->pending_email]) }}</p>
                <form method="POST" action="{{ route('account.email.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="min-h-11 font-semibold underline">{{ __('account.email.cancel') }}</button>
                </form>
            </x-ui.alert>
        @endif
        <form method="POST" action="{{ route('account.email.store') }}" class="flex flex-col gap-5">
            @csrf
            <x-ui.input name="email" type="email" :label="__('account.email.new')" autocomplete="email" maxlength="254" />
            <x-ui.input name="email_password" type="password" :label="__('account.email.password')" autocomplete="current-password" />
            <x-ui.button type="submit" class="self-start">{{ __('account.email.submit') }}</x-ui.button>
        </form>
    </x-ui.card>
    <x-ui.card class="flex w-full max-w-2xl flex-col gap-5">
        <div>
            <h2 class="text-xl leading-7 font-semibold">{{ __('account.password.title') }}</h2>
            <p class="mt-1 text-ink-muted">{{ __('account.password.intro') }}</p>
        </div>
        <form method="POST" action="{{ route('account.password.update') }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            <x-ui.input name="current_password" type="password" :label="__('account.password.current')" autocomplete="current-password" />
            <x-ui.input name="new_password" type="password" :label="__('auth.fields.new_password')" :hint="__('auth.fields.password_hint')" autocomplete="new-password" />
            <x-ui.input name="new_password_confirmation" type="password" :label="__('auth.fields.password_confirmation')" autocomplete="new-password" />
            <x-ui.button type="submit" class="self-start">{{ __('account.password.submit') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.app>
