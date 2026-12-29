<x-layouts.app :title="__('companies.positions.title')">
    <x-ui.page-header :title="__('companies.positions.title')" :intro="__('companies.positions.intro')">
        <x-ui.button :href="route('company.positions.create', $company)">{{ __('companies.positions.create') }}</x-ui.button>
    </x-ui.page-header>
    <x-ui.error-summary />
    <form method="GET" action="{{ route('company.positions.index', $company) }}" class="flex flex-wrap items-end gap-3">
        <x-ui.input name="q" type="search" :value="$search" :label="__('companies.positions.search')" optional maxlength="100" field-class="w-full max-w-md" />
        <x-ui.filter name="status" :label="__('companies.catalog.status')" :all="__('common.all')" :selected="$status?->value" :options="collect(\App\Enums\CatalogStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" />
        <x-ui.button type="submit" variant="secondary">{{ __('common.apply') }}</x-ui.button>
        @if ($search !== '' || $status)
            <x-ui.button variant="quiet" :href="route('company.positions.index', $company)">{{ __('common.clear') }}</x-ui.button>
        @endif
    </form>
    @if ($positions->isEmpty())
        @if ($search !== '' || $status)
            <x-ui.empty-state :title="__('companies.positions.no_results')" :text="__('common.no_results_hint')" />
        @else
            <x-ui.empty-state :title="__('companies.positions.empty')" :text="__('companies.positions.empty_hint')" />
        @endif
    @else
        <x-ui.table :label="__('companies.positions.title')" :columns="[__('companies.catalog.name'), __('companies.catalog.code'), __('companies.members.department'), __('companies.catalog.members'), __('companies.catalog.status'), __('companies.members.actions')]">
            @foreach ($positions as $position)
                <tr>
                    <th scope="row" class="px-4 py-2 font-medium"><a href="{{ route('company.positions.edit', [$company, $position]) }}" class="flex min-h-11 items-center text-primary underline">{{ $position->name }}</a></th>
                    <td class="px-4 py-2 whitespace-nowrap">{{ $position->code }}</td>
                    <td class="px-4 py-2">{{ $position->department?->name ?? __('common.none') }}</td>
                    <td class="px-4 py-2 tabular-nums"><a href="{{ route('company.members.index', [$company, 'position' => $position->public_id]) }}" class="flex min-h-11 items-center text-primary underline" aria-label="{{ __('companies.catalog.members') }}: {{ $position->name }}, {{ $position->memberships_count }}">{{ $position->memberships_count }}</a></td>
                    <td class="px-4 py-2"><x-ui.badge :tone="$position->status->tone()">{{ $position->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-2">
                        <div class="-mx-4 flex">
                            @if ($position->isActive())
                                <x-ui.confirm :id="'archive-'.$position->public_id" class="text-sm" :action="route('company.positions.archive', [$company, $position])" :label="__('companies.positions.archive')">{{ __('companies.positions.archive_confirm', ['name' => $position->name]) }}</x-ui.confirm>
                            @else
                                <x-ui.confirm :id="'restore-'.$position->public_id" class="text-sm" variant="primary" :action="route('company.positions.restore', [$company, $position])" :label="__('companies.positions.restore')">{{ __('companies.positions.restore_confirm', ['name' => $position->name]) }}</x-ui.confirm>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        @include('partials.pagination', ['paginator' => $positions])
    @endif
</x-layouts.app>
