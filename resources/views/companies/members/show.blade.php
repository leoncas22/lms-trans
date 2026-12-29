<x-layouts.app :title="__('companies.members.detail')">
    <x-ui.page-header :title="$member->name()" :intro="__('companies.members.detail')" />
    <x-ui.card>
        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
            <div><dt class="text-sm text-ink-muted">{{ __('companies.members.email') }}</dt><dd class="break-all">{{ $member->user->email }}</dd></div>
            <div><dt class="text-sm text-ink-muted">{{ __('companies.members.employee_number') }}</dt><dd>{{ $member->employee_number ?? __('common.none') }}</dd></div>
            <div><dt class="text-sm text-ink-muted">{{ __('companies.members.roles') }}</dt><dd>{{ $member->roles->map(fn ($assigned) => $assigned->role->label())->join(', ') ?: __('common.none') }}</dd></div>
            <div><dt class="text-sm text-ink-muted">{{ __('companies.members.status') }}</dt><dd>@include('partials.membership-status')</dd></div>
            <div><dt class="text-sm text-ink-muted">{{ __('companies.members.joined') }}</dt><dd><x-ui.time :value="$member->joined_at" format="D MMM YYYY" /></dd></div>
            @if ($member->expires_at)
                <div><dt class="text-sm text-ink-muted">{{ __('companies.members.expires') }}</dt><dd><x-ui.time :value="$member->expires_at" /></dd></div>
            @endif
        </dl>
    </x-ui.card>
</x-layouts.app>
