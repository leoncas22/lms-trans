<x-ui.card class="flex flex-col gap-5">
    <div>
        <h2 class="text-xl leading-7 font-semibold">{{ __('account.sessions.title') }}</h2>
        <p class="mt-1 text-ink-muted">{{ __('account.sessions.intro') }}</p>
    </div>
    @if ($ended)
        <x-ui.alert tone="success">{{ __('account.sessions.revoked') }}</x-ui.alert>
    @endif
    <ul class="divide-y divide-line">
        @foreach ($sessions as $session)
            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                <span class="font-medium">{{ $session['device'] }}</span>
                <span class="text-sm text-ink-muted tabular-nums">{{ $session['ip'] }}</span>
                <span class="text-sm text-ink-muted">{{ __('account.sessions.last_active', ['time' => $session['lastActive']]) }}</span>
                @if ($session['isCurrent'])
                    <x-ui.badge tone="info">{{ __('account.sessions.current') }}</x-ui.badge>
                @endif
            </li>
        @endforeach
    </ul>
    <x-ui.button variant="secondary" wire:click="revokeOthers" loading="revokeOthers" class="self-start">{{ __('account.sessions.revoke') }}</x-ui.button>
</x-ui.card>
