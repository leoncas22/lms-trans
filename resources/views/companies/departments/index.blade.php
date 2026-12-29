<x-layouts.app :title="__('companies.departments.title')">
    <x-ui.page-header :title="__('companies.departments.title')" :intro="__('companies.departments.intro')">
        <x-ui.button :href="route('company.departments.create', $company)">{{ __('companies.departments.create') }}</x-ui.button>
    </x-ui.page-header>
    <x-ui.error-summary />
    <form method="GET" action="{{ route('company.departments.index', $company) }}" class="flex flex-wrap items-end gap-3">
        <x-ui.input name="q" type="search" :value="$search" :label="__('companies.departments.search')" optional maxlength="100" field-class="w-full max-w-md" />
        <x-ui.filter name="status" :label="__('companies.catalog.status')" :all="__('common.all')" :selected="$status?->value" :options="collect(\App\Enums\CatalogStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" />
        <x-ui.button type="submit" variant="secondary">{{ __('common.apply') }}</x-ui.button>
        @if ($search !== '' || $status)
            <x-ui.button variant="quiet" :href="route('company.departments.index', $company)">{{ __('common.clear') }}</x-ui.button>
        @endif
    </form>
    @if ($departments->isEmpty())
        @if ($search !== '' || $status)
            <x-ui.empty-state :title="__('companies.departments.no_results')" :text="__('common.no_results_hint')" />
        @else
            <x-ui.empty-state :title="__('companies.departments.empty')" :text="__('companies.departments.empty_hint')" />
        @endif
    @else
        <x-ui.table :label="__('companies.departments.title')" :columns="[__('companies.catalog.name'), __('companies.catalog.code'), __('companies.catalog.members'), __('companies.catalog.status'), __('companies.members.actions')]">
            @foreach ($departments as $department)
                <tr>
                    <th scope="row" class="px-4 py-2 font-medium"><a href="{{ route('company.departments.edit', [$company, $department]) }}" class="flex min-h-11 items-center text-primary underline">{{ $department->name }}</a></th>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $department->code }}</td>
                    <td class="px-4 py-2 tabular-nums"><a href="{{ route('company.members.index', [$company, 'department' => $department->public_id]) }}" class="flex min-h-11 items-center text-primary underline" aria-label="{{ __('companies.catalog.members') }}: {{ $department->name }}, {{ $department->memberships_count }}">{{ $department->memberships_count }}</a></td>
                    <td class="px-4 py-2"><x-ui.badge :tone="$department->status->tone()">{{ $department->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-2">
                        <div class="-mx-4 flex">
                            @if ($department->isActive())
                                <x-ui.confirm :id="'archive-'.$department->public_id" class="text-sm" :action="route('company.departments.archive', [$company, $department])" :label="__('companies.departments.archive')">{{ __('companies.departments.archive_confirm', ['name' => $department->name]) }}</x-ui.confirm>
                            @else
                                <x-ui.confirm :id="'restore-'.$department->public_id" class="text-sm" variant="primary" :action="route('company.departments.restore', [$company, $department])" :label="__('companies.departments.restore')">{{ __('companies.departments.restore_confirm', ['name' => $department->name]) }}</x-ui.confirm>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        @include('partials.pagination', ['paginator' => $departments])
    @endif
</x-layouts.app>
