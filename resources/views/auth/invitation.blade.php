<x-layouts.auth :title="__('invitations.accept.title', ['company' => $invitation->company->name])" :intro="__('invitations.accept.intro', ['email' => $invitation->email])">
    @if ($step === 'other-account')
        <x-ui.alert tone="warning">
            <p class="font-semibold">{{ __('invitations.accept.other_account.title') }}</p>
            <p>{{ __('invitations.accept.other_account.text', ['email' => $invitation->email, 'current' => auth()->user()->email]) }}</p>
        </x-ui.alert>
        <form method="POST" action="{{ route('logout') }}" class="flex flex-col">
            @csrf
            <x-ui.button type="submit">{{ __('auth.logout') }}</x-ui.button>
        </form>
    @else
        <dl>
            <x-ui.detail :label="__('invitations.accept.roles')">{{ $invitation->roles->map(fn ($invited) => $invited->role->label())->join(', ') }}</x-ui.detail>
        </dl>
        @if ($step === 'register')
            <p class="text-ink-muted">{{ __('invitations.accept.register_intro') }}</p>
            <form method="POST" action="{{ route('invitation.register') }}" class="flex flex-col gap-5">
                @csrf
                <input type="email" value="{{ $invitation->email }}" autocomplete="username" readonly tabindex="-1" aria-hidden="true" class="hidden" />
                <x-ui.input name="name" :label="__('account.profile.name')" :value="$invitation->display_name" autocomplete="name" maxlength="255" />
                <x-ui.input name="password" type="password" :label="__('auth.fields.password')" :hint="__('auth.fields.password_hint')" autocomplete="new-password" />
                <x-ui.input name="password_confirmation" type="password" :label="__('auth.fields.repeat_password')" autocomplete="new-password" />
                <x-ui.button type="submit">{{ __('invitations.accept.register') }}</x-ui.button>
            </form>
        @elseif ($step === 'sign-in')
            <p class="text-ink-muted">{{ __('invitations.accept.sign_in_intro') }}</p>
            <x-ui.button :href="route('login')">{{ __('invitations.accept.sign_in') }}</x-ui.button>
        @else
            <p class="text-ink-muted">{{ __('invitations.accept.accept_intro') }}</p>
            <form method="POST" action="{{ route('invitation.accept') }}" class="flex flex-col">
                @csrf
                <x-ui.button type="submit">{{ __('invitations.accept.accept') }}</x-ui.button>
            </form>
        @endif
    @endif
</x-layouts.auth>
