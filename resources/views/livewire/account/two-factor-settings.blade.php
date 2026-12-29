<x-ui.card class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="text-xl leading-7 font-semibold">{{ __('account.two_factor.title') }}</h2>
        <x-ui.badge :tone="$enabled ? 'success' : 'neutral'">{{ $enabled ? __('account.two_factor.enabled') : __('account.two_factor.disabled') }}</x-ui.badge>
    </div>
    <p class="max-w-[70ch] text-ink-muted">{{ __('account.two_factor.intro') }}</p>

    @if ($recoveryCodes !== [])
        <x-ui.alert tone="warning">
            <h3 class="font-semibold">{{ __('account.two_factor.recovery_title') }}</h3>
            <p>{{ __('account.two_factor.recovery_intro') }}</p>
            <ul class="mt-3 grid gap-x-8 gap-y-1 font-mono sm:grid-cols-2">
                @foreach ($recoveryCodes as $recoveryCode)
                    <li class="break-all">{{ $recoveryCode }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($secret)
        <form wire:submit="confirmSetup" class="flex max-w-md flex-col gap-5">
            <p>{{ __('account.two_factor.scan') }}</p>
            <div role="img" aria-label="{{ __('account.two_factor.qr_label') }}" class="self-start rounded-card border border-line bg-surface p-3">{!! $qrCode !!}</div>
            <p>{{ __('account.two_factor.manual') }} <code class="block font-mono break-all">{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
            <x-ui.input name="code" wire:model="code" :label="__('auth.fields.code')" :hint="__('account.two_factor.confirm_intro')" inputmode="numeric" autocomplete="one-time-code" maxlength="10" />
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit" loading="confirmSetup">{{ __('account.two_factor.confirm') }}</x-ui.button>
                <x-ui.button variant="secondary" wire:click="cancelSetup" loading="cancelSetup">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    @elseif ($enabled)
        <div class="flex flex-col gap-4">
            <x-ui.input name="code" wire:model="code" :label="__('account.two_factor.manage_code')" :hint="__('account.two_factor.manage_intro')" autocomplete="one-time-code" maxlength="50" field-class="max-w-md" />
            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="secondary" wire:click="regenerateRecoveryCodes" loading="regenerateRecoveryCodes">{{ __('account.two_factor.regenerate') }}</x-ui.button>
                <x-ui.button variant="secondary" wire:click="beginSetup" loading="beginSetup">{{ __('account.two_factor.replace') }}</x-ui.button>
                @unless ($required)
                    <x-ui.button variant="danger" wire:click="disable" loading="disable">{{ __('account.two_factor.disable') }}</x-ui.button>
                @endunless
            </div>
            @if ($required)
                <p class="text-sm text-ink-muted">{{ __('account.two_factor.required') }}</p>
            @endif
        </div>
    @else
        <x-ui.button wire:click="beginSetup" loading="beginSetup" class="self-start">{{ __('account.two_factor.enable') }}</x-ui.button>
    @endif
</x-ui.card>
