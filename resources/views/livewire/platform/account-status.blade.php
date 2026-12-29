@use('App\Enums\LockClassification')
@use('App\Enums\LockType')
@use('App\Notifications\Platform\AdministratorLockedNotice')

<div class="flex flex-col gap-6">
    <form wire:submit="find" class="flex max-w-md flex-col gap-4">
        <x-ui.input name="email" type="email" wire:model="email" :label="__('auth.fields.email')" autocomplete="off" />
        <x-ui.button type="submit" loading="find" class="self-start">{{ __('platform.accounts.find') }}</x-ui.button>
    </form>

    <div aria-live="polite" class="flex flex-col gap-6">
        @if ($message !== '')
            <x-ui.alert tone="success">{{ $message }}</x-ui.alert>
        @endif

        @error('lock')
            <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
        @enderror

        @if ($account)
            <x-ui.card class="flex flex-col items-start gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl leading-7 font-semibold break-words">{{ $account->name }}</h2>
                    <x-ui.badge :tone="$account->isActive() ? 'success' : 'danger'">{{ $account->isActive() ? __('platform.accounts.active') : __('platform.accounts.is_locked') }}</x-ui.badge>
                </div>
                <p class="break-all text-ink-muted">{{ $account->email }}</p>
                <p class="text-ink-muted">{{ __('platform.accounts.last_login') }}: <x-ui.time :value="$account->last_login_at" /></p>
                @if ($account->isActive() && ! $account->canSignIn())
                    <x-ui.badge tone="warning">{{ __('platform.accounts.reset_required') }}</x-ui.badge>
                @endif
                @can('lock', $account)
                    @if ($step === null)
                        <x-ui.button variant="danger" wire:click="review" loading="review"><x-ui.icon name="lock" /> {{ __('platform.accounts.lock') }}</x-ui.button>
                    @endif
                @elsecan('unlock', $account)
                    <div class="flex flex-wrap gap-3">
                        @if ($canEscalate && $step === null)
                            <x-ui.button variant="danger" wire:click="reviewEscalation" loading="reviewEscalation"><x-ui.icon name="lock" /> {{ __('platform.accounts.escalate') }}</x-ui.button>
                        @endif
                        <x-ui.button variant="secondary" wire:click="unlock" loading="unlock">{{ __('platform.accounts.unlock') }}</x-ui.button>
                    </div>
                @else
                    <p>{{ __('platform.accounts.own_account') }}</p>
                @endcan
            </x-ui.card>
        @endif
    </div>

    @if ($canEscalate && $step === 'escalate')
        <x-ui.card class="flex flex-col gap-5" wire:key="escalate">
            <div>
                <h2 id="escalate-step" tabindex="-1" x-init="$el.focus()" class="text-xl leading-7 font-semibold">{{ __('platform.accounts.escalate_title', ['name' => $account->name]) }}</h2>
                <p class="mt-1 max-w-[70ch] text-ink-muted">{{ __('platform.accounts.escalate_effect') }}</p>
            </div>
            <p class="max-w-[70ch]">{{ __('platform.accounts.type_effects')['SECURITY'] }}</p>
            <form wire:submit="escalate" class="flex max-w-2xl flex-col gap-5">
                <x-ui.textarea name="reason" wire:model="reason" maxlength="1000" :label="__('platform.accounts.escalate_reason')" :hint="__('platform.accounts.reason_hint')" />
                <div class="flex flex-col gap-1">
                    <label class="flex min-h-11 items-center gap-3"><input id="acknowledged" type="checkbox" wire:model="acknowledged" @error('acknowledged') aria-invalid="true" aria-describedby="acknowledged-error" @enderror class="size-5 shrink-0 accent-primary" /> {{ __('platform.accounts.escalate_acknowledge') }}</label>
                    @error('acknowledged')
                        <p id="acknowledged-error" class="text-sm font-medium text-danger-ink">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit" variant="danger" loading="escalate"><x-ui.icon name="lock" /> {{ __('platform.accounts.escalate_now') }}</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="cancel">{{ __('common.cancel') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    @if ($account && in_array($step, ['reason', 'confirm'], true))
        <x-ui.card class="flex flex-col gap-5" wire:key="lock-{{ $step }}">
            <div>
                <h2 id="lock-step" tabindex="-1" x-init="$el.focus()" class="text-xl leading-7 font-semibold">{{ $step === 'reason' ? __('platform.accounts.lock_title', ['name' => $account->name]) : __('platform.accounts.final_title', ['name' => $account->name]) }}</h2>
                <p class="mt-1 max-w-[70ch] text-ink-muted">{{ __('platform.accounts.lock_effect') }}</p>
            </div>

            @if ($listChanged)
                <x-ui.alert tone="danger">{{ __('platform.accounts.list_changed') }}</x-ui.alert>
            @endif

            @if ($companies->isEmpty())
                <x-ui.alert tone="info">{{ __('platform.accounts.none_affected') }}</x-ui.alert>
            @else
                <x-ui.alert tone="warning">
                    <p class="font-semibold">{{ __('platform.accounts.affected_warning') }}</p>
                    <ul class="mt-2 flex list-disc flex-col gap-1 pl-5">
                        @foreach ($companies as $company)
                            <li class="break-words">
                                <span class="font-medium">{{ $company->name }}</span>
                                @if (AdministratorLockedNotice::addressFor($company, $account) === null)
                                    <span class="block text-sm">{{ __('platform.accounts.no_address') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2">{{ __('platform.accounts.affected_next') }}</p>
                </x-ui.alert>
                @include('partials.mail-notice')
            @endif

            @if ($companies->isNotEmpty())
                <p class="max-w-[70ch]">{{ __('platform.accounts.always_security') }}</p>
            @endif

            @if ($step === 'reason')
                <form wire:submit="proceed" class="flex max-w-2xl flex-col gap-5">
                    @if ($companies->isEmpty())
                        <x-ui.select name="type" wire:model.live="type" :label="__('platform.accounts.type')" :hint="__('platform.accounts.type_hint')" :placeholder="__('platform.accounts.type_choose')" :options="__('platform.accounts.types')" />
                    @endif
                    @if ($lockType)
                        <p class="max-w-[70ch]" aria-live="polite">{{ __('platform.accounts.type_effects')[$lockType->value] }}</p>
                    @endif
                    <x-ui.textarea name="reason" wire:model="reason" maxlength="1000" :label="__('platform.accounts.reason')" :hint="__('platform.accounts.reason_hint')" />
                    <div class="flex flex-col gap-1">
                        <label class="flex min-h-11 items-center gap-3"><input id="acknowledged" type="checkbox" wire:model="acknowledged" @error('acknowledged') aria-invalid="true" aria-describedby="acknowledged-error" @enderror class="size-5 shrink-0 accent-primary" /> {{ $companies->isEmpty() ? __('platform.accounts.acknowledge') : __('platform.accounts.acknowledge_affected') }}</label>
                        @error('acknowledged')
                            <p id="acknowledged-error" class="text-sm font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <x-ui.button type="submit" loading="proceed">{{ __('platform.accounts.proceed') }}</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="cancel">{{ __('common.cancel') }}</x-ui.button>
                    </div>
                </form>
            @else
                <p class="max-w-[70ch]">{{ __('platform.accounts.type_effects')[$lockType->value] }}</p>
                <dl class="flex flex-col gap-4"><x-ui.detail :label="__('platform.accounts.type')">{{ $lockType->label() }}</x-ui.detail><x-ui.detail :label="__('platform.accounts.reason')"><span class="break-words whitespace-pre-line">{{ $reason }}</span></x-ui.detail></dl>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button variant="danger" wire:click="lock" loading="lock"><x-ui.icon name="lock" /> {{ __('platform.accounts.lock_now') }}</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="cancel">{{ __('common.cancel') }}</x-ui.button>
                </div>
            @endif
        </x-ui.card>
    @endif

    @if ($lastLock)
        <x-ui.card class="flex flex-col gap-5">
            <h2 class="text-xl leading-7 font-semibold">{{ __('platform.accounts.record') }}</h2>
            <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                <x-ui.detail :label="__('audit.columns.time')"><x-ui.time :value="$lastLock->created_at" /></x-ui.detail>
                <x-ui.detail :label="__('audit.columns.actor')">{{ $lastLock->actor?->name ?? __('audit.system') }}</x-ui.detail>
                @if (isset($lastLock->changes['type']))
                    <x-ui.detail :label="__('platform.accounts.type')">{{ LockType::from($lastLock->changes['type'])->label() }}</x-ui.detail>
                @endif
                @if (isset($lastLock->changes['reason']))
                    <x-ui.detail :label="__('platform.accounts.classification')">{{ LockClassification::from($lastLock->changes['classification'])->label() }}</x-ui.detail>
                    <x-ui.detail :label="__('platform.accounts.reason')"><span class="break-words whitespace-pre-line">{{ $lastLock->changes['reason'] }}</span></x-ui.detail>
                @endif
            </dl>
            @if ($escalation)
                <div class="flex flex-col gap-4 border-t border-line pt-5">
                    <h3 class="font-semibold">{{ __('platform.accounts.escalation') }}</h3>
                    <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                        <x-ui.detail :label="__('audit.columns.time')"><x-ui.time :value="$escalation->created_at" /></x-ui.detail>
                        <x-ui.detail :label="__('audit.columns.actor')">{{ $escalation->actor?->name ?? __('audit.system') }}</x-ui.detail>
                        <x-ui.detail :label="__('platform.accounts.escalate_reason')"><span class="break-words whitespace-pre-line">{{ $escalation->changes['reason'] }}</span></x-ui.detail>
                        <x-ui.detail :label="__('platform.accounts.invitations_revoked')">{{ $escalation->changes['invitations_revoked'] }}</x-ui.detail>
                    </dl>
                </div>
            @endif
            @if ($companies->isNotEmpty())
                <div>
                    <h3 class="font-semibold">{{ __('platform.accounts.affected') }}</h3>
                    <p class="mt-1 max-w-[70ch] text-ink-muted">{{ __('platform.accounts.recovery') }}</p>
                    <ul class="mt-2 divide-y divide-line">
                        @foreach ($companies as $company)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-1">
                                <a href="{{ route('platform.companies.administrators.index', $company) }}" class="flex min-h-11 items-center break-words text-primary underline">{{ $company->name }}</a>
                                @if (in_array($company->id, $administered, true))
                                    <x-ui.badge tone="success">{{ __('platform.accounts.covered') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="warning">{{ __('platform.companies.administrators.missing') }}</x-ui.badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
                @include('partials.mail-notice')
            @endif
        </x-ui.card>
    @endif
</div>
