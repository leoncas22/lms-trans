@use('App\Enums\CompanyRole')

<x-layouts.app :title="__('companies.members.edit_roles')">
    <x-ui.page-header :title="__('companies.members.edit_roles')" :intro="$member->name()" />
    <x-ui.error-summary />
    <x-ui.card class="flex w-full max-w-2xl flex-col gap-5">
        <p class="text-ink-muted">{{ __('companies.members.roles_intro') }}</p>
        <x-ui.alert tone="info">{{ $member->hasRole(CompanyRole::CompanyAdmin) ? __('companies.members.admin_role_note') : __('companies.members.admin_role_hint') }}</x-ui.alert>
        <form method="POST" action="{{ route('company.members.roles.update', [$member->company, $member]) }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            @include('partials.role-choices', ['chosen' => $member->roles->map(fn ($assigned) => $assigned->role->value)->all()])
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('common.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('company.members.show', [$member->company, $member])">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
