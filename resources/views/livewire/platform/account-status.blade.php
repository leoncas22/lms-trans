<div class="flex flex-col gap-6">
    <form wire:submit="find" class="flex max-w-md flex-col gap-4">
        <x-ui.input name="email" type="email" wire:model="email" :label="__('auth.fields.email')" autocomplete="off" />
        <x-ui.button type="submit" loading="find" class="self-start">{{ __('platform.accounts.find') }}</x-ui.button>
    </form>

    <div aria-live="polite" class="flex flex-col gap-6">
        @if ($message !== '')
            <x-ui.alert tone="success">{{ $message }}</x-ui.alert>
        @endif

        @if ($account)
            <x-ui.card class="flex flex-col items-start gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl leading-7 font-semibold break-words">{{ $account->name }}</h2>
                    <x-ui.badge :tone="$account->isActive() ? 'success' : 'danger'">{{ $account->isActive() ? __('platform.accounts.active') : __('platform.accounts.is_locked') }}</x-ui.badge>
                </div>
                <p class="break-all text-ink-muted">{{ $account->email }}</p>
                <p class="text-ink-muted">{{ __('platform.accounts.last_login') }}: <x-ui.time :value="$account->last_login_at" /></p>
                @can('lock', $account)
                    <x-ui.button variant="danger" data-dialog-open="lock-account"><x-ui.icon name="lock" /> {{ __('platform.accounts.lock') }}</x-ui.button>
                    <x-ui.dialog id="lock-account" :title="__('platform.accounts.lock')">
                        {{ __('platform.accounts.lock_confirm', ['name' => $account->name]) }}
                        <x-slot:action>
                            <x-ui.button variant="danger" data-dialog-close wire:click="lock">{{ __('platform.accounts.lock') }}</x-ui.button>
                        </x-slot:action>
                    </x-ui.dialog>
                @elsecan('unlock', $account)
                    <x-ui.button variant="secondary" wire:click="unlock" loading="unlock">{{ __('platform.accounts.unlock') }}</x-ui.button>
                @else
                    <p>{{ __('platform.accounts.own_account') }}</p>
                @endcan
            </x-ui.card>
        @endif
    </div>
</div>
