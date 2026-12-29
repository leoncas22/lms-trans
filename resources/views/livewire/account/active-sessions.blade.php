<x-ui.card class="flex flex-col gap-5">
    <div>
        <h2 class="text-xl leading-7 font-semibold">{{ __('account.sessions.title') }}</h2>
        <p class="mt-1 text-ink-muted">{{ __('account.sessions.intro') }}</p>
    </div>
    @if ($ended)
        <x-ui.alert tone="success">{{ __('account.sessions.ended') }}</x-ui.alert>
    @endif
    <ul class="divide-y divide-line">
        @foreach ($sessions as $session)
            <li wire:key="session-{{ $session['reference'] }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 py-3">
                <span class="font-medium">{{ $session['device'] }}</span>
                <span class="text-sm text-ink-muted tabular-nums">{{ $session['ip'] }}</span>
                <span class="text-sm text-ink-muted">{{ __('account.sessions.last_active', ['time' => $session['lastActive']]) }}</span>
                @if ($session['isCurrent'])
                    <x-ui.badge tone="info">{{ __('account.sessions.current') }}</x-ui.badge>
                @else
                    <x-ui.button variant="quiet" class="ml-auto text-sm" wire:click="revoke('{{ $session['reference'] }}')" loading="revoke('{{ $session['reference'] }}')" aria-label="{{ __('account.sessions.end_one_label', ['device' => $session['device'], 'ip' => $session['ip']]) }}">{{ __('account.sessions.end_one') }}</x-ui.button>
                @endif
            </li>
        @endforeach
    </ul>
    <x-ui.button variant="secondary" wire:click="revokeOthers" loading="revokeOthers" class="self-start">{{ __('account.sessions.revoke') }}</x-ui.button>
</x-ui.card>
