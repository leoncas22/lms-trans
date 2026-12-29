<x-layouts.app :title="__('platform.companies.title')">
    <x-ui.page-header :title="__('platform.companies.title')" :intro="__('platform.companies.intro')">
        <x-ui.button :href="route('platform.companies.create')">{{ __('platform.companies.create') }}</x-ui.button>
    </x-ui.page-header>
    <form method="GET" action="{{ route('platform.companies.index') }}" class="flex flex-wrap items-end gap-3">
        <x-ui.input name="q" type="search" :value="$search" :label="__('platform.companies.search')" optional maxlength="100" field-class="w-full max-w-md" />
        <x-ui.filter name="status" :label="__('platform.companies.fields.status')" :all="__('common.all')" :selected="$status?->value" :options="collect(\App\Enums\CompanyStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" />
        <x-ui.button type="submit" variant="secondary">{{ __('common.apply') }}</x-ui.button>
        @if ($search !== '' || $status)
            <x-ui.button variant="quiet" :href="route('platform.companies.index')">{{ __('common.clear') }}</x-ui.button>
        @endif
    </form>
    @if ($companies->isEmpty())
        @if ($search !== '' || $status)
            <x-ui.empty-state :title="__('platform.companies.no_results')" :text="__('common.no_results_hint')" />
        @else
            <x-ui.empty-state :title="__('platform.companies.empty')" :text="__('platform.companies.empty_hint')">
                <x-ui.button :href="route('platform.companies.create')" class="mt-2">{{ __('platform.companies.create') }}</x-ui.button>
            </x-ui.empty-state>
        @endif
    @else
        <x-ui.table :label="__('platform.companies.title')" :columns="[__('platform.companies.fields.name'), __('platform.companies.fields.code'), __('platform.companies.fields.status'), __('platform.companies.administrators.title'), __('platform.companies.fields.created')]">
            @foreach ($companies as $company)
                <tr>
                    <th scope="row" class="px-4 py-2 font-medium"><a href="{{ route('platform.companies.show', $company) }}" class="flex min-h-11 items-center text-primary underline">{{ $company->name }}</a></th>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $company->code }}</td>
                    <td class="px-4 py-2"><x-ui.badge :tone="$company->status->tone()">{{ $company->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-2">
                        @if (in_array($company->id, $administered, true))
                            {{ __('platform.companies.administrators.active') }}
                        @else
                            <x-ui.badge tone="warning">{{ __('platform.companies.administrators.missing') }}</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-4 py-2"><x-ui.time :value="$company->created_at" format="D MMM YYYY" /></td>
                </tr>
            @endforeach
        </x-ui.table>
        @include('partials.pagination', ['paginator' => $companies])
    @endif
</x-layouts.app>
