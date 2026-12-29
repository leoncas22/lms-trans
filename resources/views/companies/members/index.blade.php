<x-layouts.app :title="__('companies.members.title')">
    <x-ui.page-header :title="__('companies.members.title')" :intro="__('companies.members.intro')">
        @can('create', \App\Models\Invitation::class)
            <x-ui.button :href="route('company.invitations.create', app(\App\Support\Tenancy\CompanyContext::class)->company())">{{ __('invitations.create') }}</x-ui.button>
        @endcan
    </x-ui.page-header>
    <livewire:organization.member-directory />
</x-layouts.app>
