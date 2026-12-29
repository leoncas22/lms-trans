@use('App\Enums\CompanyStatus')

<x-layouts.app :title="$company->name">
    <x-ui.page-header :title="$company->name" :intro="$company->code">
        <div class="flex flex-wrap gap-3">
            <x-ui.button variant="secondary" :href="route('platform.companies.edit', $company)">{{ __('platform.companies.edit') }}</x-ui.button>
            <x-ui.button :href="route('platform.companies.administrators.index', $company)">{{ __('platform.companies.administrators.manage') }}</x-ui.button>
        </div>
    </x-ui.page-header>
    <x-ui.error-summary />
    @unless ($hasActiveAdmin)
        <x-ui.alert tone="warning">
            <p>{{ __('platform.companies.no_admin') }}</p>
            <a href="{{ route('platform.companies.administrators.index', $company) }}" class="inline-flex min-h-11 items-center font-semibold underline">{{ __('platform.companies.administrators.invite') }}</a>
        </x-ui.alert>
    @endunless
    <x-ui.card class="flex flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl leading-7 font-semibold">{{ __('platform.companies.profile') }}</h2>
            <x-ui.badge :tone="$company->status->tone()">{{ $company->status->label() }}</x-ui.badge>
        </div>
        @if ($company->logo_path)
            <img src="{{ route('platform.companies.logo', $company) }}" alt="{{ __('platform.companies.logo.alt', ['name' => $company->name]) }}" class="h-20 max-w-full self-start object-contain" />
        @endif
        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.detail :label="__('platform.companies.fields.email')">{{ $company->email ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('platform.companies.fields.phone')">{{ $company->phone ?? __('common.none') }}</x-ui.detail>
            <x-ui.detail :label="__('platform.companies.fields.address')"><span class="whitespace-pre-line">{{ $company->address ?? __('common.none') }}</span></x-ui.detail>
            <x-ui.detail :label="__('platform.companies.fields.timezone')">{{ $company->timezone }}</x-ui.detail>
            <x-ui.detail :label="__('platform.companies.fields.locale')">{{ $company->locale === 'en' ? 'English' : 'Bahasa Indonesia' }}</x-ui.detail>
            <x-ui.detail :label="__('platform.companies.fields.created')"><x-ui.time :value="$company->created_at" /></x-ui.detail>
            <x-ui.detail :label="__('platform.companies.administrators.title')">{{ $administrators }}</x-ui.detail>
            <x-ui.detail :label="__('platform.companies.active_members')">{{ $activeMembers }}</x-ui.detail>
            @if ($company->suspended_at)
                <x-ui.detail :label="__('platform.companies.fields.suspended')"><x-ui.time :value="$company->suspended_at" /></x-ui.detail>
            @elseif ($company->archived_at)
                <x-ui.detail :label="__('platform.companies.fields.archived')"><x-ui.time :value="$company->archived_at" /></x-ui.detail>
            @endif
        </dl>
    </x-ui.card>
    <x-ui.card class="flex flex-col gap-3">
        <h2 class="text-xl leading-7 font-semibold">{{ __('platform.companies.access.title') }}</h2>
        <p class="max-w-[70ch] text-ink-muted">{{ __('platform.companies.access.'.$company->status->value) }}</p>
        <div class="flex flex-wrap gap-3">
            @unless ($company->isActive())
                <x-ui.confirm id="activate" trigger="secondary" variant="primary" :action="route('platform.companies.status', $company)" :fields="['status' => CompanyStatus::Active->value]" :label="__('platform.companies.access.activate')">{{ __('platform.companies.access.activate_confirm', ['name' => $company->name]) }}</x-ui.confirm>
            @endunless
            @if ($company->isActive())
                <x-ui.confirm id="suspend" trigger="secondary" :action="route('platform.companies.status', $company)" :fields="['status' => CompanyStatus::Suspended->value]" :label="__('platform.companies.access.suspend')">{{ __('platform.companies.access.suspend_confirm', ['name' => $company->name]) }}</x-ui.confirm>
            @endif
            @if ($company->status !== CompanyStatus::Archived)
                <x-ui.confirm id="archive" trigger="secondary" :action="route('platform.companies.status', $company)" :fields="['status' => CompanyStatus::Archived->value]" :label="__('platform.companies.access.archive')">{{ __('platform.companies.access.archive_confirm', ['name' => $company->name]) }}</x-ui.confirm>
            @endif
        </div>
    </x-ui.card>
    @include('partials.history', ['title' => __('platform.companies.history'), 'entries' => $history])
</x-layouts.app>
