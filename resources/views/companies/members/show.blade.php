@use('App\Enums\MembershipStatus')

<x-layouts.app :title="__('companies.members.detail')">
    <x-ui.page-header :title="$member->name()" :intro="__('companies.members.detail')">
        <div class="flex flex-wrap gap-3">
            @can('update', $member)
                <x-ui.button :href="route('company.members.edit', [$member->company, $member])">{{ __('companies.members.edit') }}</x-ui.button>
            @endcan
            @can('assignRoles', $member)
                <x-ui.button variant="secondary" :href="route('company.members.roles.edit', [$member->company, $member])">{{ __('companies.members.edit_roles') }}</x-ui.button>
            @endcan
            @can('suspend', $member)
                <x-ui.confirm id="suspend" trigger="secondary" :action="route('company.members.suspend', [$member->company, $member])" :label="__('companies.members.suspend')">{{ __('companies.members.suspend_confirm', ['name' => $member->name(), 'company' => $member->company->name]) }}</x-ui.confirm>
            @elsecan('reactivate', $member)
                <x-ui.confirm id="reactivate" trigger="secondary" variant="primary" :action="route('company.members.reactivate', [$member->company, $member])" :label="__('companies.members.reactivate')">{{ __('companies.members.reactivate_confirm', ['name' => $member->name(), 'company' => $member->company->name]) }}</x-ui.confirm>
            @endcan
        </div>
    </x-ui.page-header>
    <x-ui.error-summary />
    <x-ui.card>
        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.detail :label="__('companies.members.account_name')">{{ $member->user->name }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.email')">{{ $member->user->email }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.account_status')">{{ __('companies.account_status.'.$member->user->status->value) }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.employee_number')">{{ $member->employee_number ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.department')">{{ $member->department?->name ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.position')">{{ $member->position?->name ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.employment_status')">{{ $member->employment_status?->label() ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.hired_on')">{{ $member->hired_on?->locale(app()->getLocale())->isoFormat('D MMM YYYY') ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('companies.members.membership_status')">@include('partials.membership-status')</x-ui.detail>
            <x-ui.detail :label="__('companies.members.joined')"><x-ui.time :value="$member->joined_at" format="D MMM YYYY" /></x-ui.detail>
            @if ($member->expires_at)
                <x-ui.detail :label="__('companies.members.expires')"><x-ui.time :value="$member->expires_at" /></x-ui.detail>
            @endif
        </dl>
    </x-ui.card>
    <x-ui.card class="flex flex-col gap-4">
        <h2 class="text-xl leading-7 font-semibold">{{ __('companies.members.roles') }}</h2>
        <ul class="flex flex-wrap gap-2">
            @forelse ($member->roles as $assigned)
                <li><x-ui.badge tone="info">{{ $assigned->role->label() }}</x-ui.badge></li>
            @empty
                <li>{{ __('common.none') }}</li>
            @endforelse
        </ul>
        <h3 class="font-semibold">{{ __('companies.members.permissions') }}</h3>
        @if ($member->status !== MembershipStatus::Active)
            <p class="text-ink-muted">{{ __('companies.members.inactive_permissions') }}</p>
        @endif
        <ul class="list-disc pl-5">
            @forelse ($member->permissions() as $permission)
                <li>{{ $permission->label() }}</li>
            @empty
                <li>{{ __('companies.members.no_permissions') }}</li>
            @endforelse
        </ul>
    </x-ui.card>
    @if ($history !== null)
        @include('partials.history', ['title' => __('companies.members.history'), 'entries' => $history])
    @endif
</x-layouts.app>
