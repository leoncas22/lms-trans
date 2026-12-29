<x-layouts.app :title="$position ? __('companies.positions.edit') : __('companies.positions.create')">
    <x-ui.page-header :title="$position ? __('companies.positions.edit') : __('companies.positions.create')" :intro="$position?->name" />
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ $position ? route('company.positions.update', [$company, $position]) : route('company.positions.store', $company) }}" class="flex flex-col gap-5">
            @csrf
            @if ($position)
                @method('PUT')
            @endif
            <x-ui.input name="name" :value="$position?->name" :label="__('companies.catalog.name')" maxlength="255" autocomplete="off" />
            <x-ui.input name="position_code" :value="$position?->code" :label="__('companies.catalog.code')" :hint="__('companies.catalog.code_hint')" maxlength="20" autocomplete="off" class="uppercase" />
            <x-ui.select name="department" :selected="$position?->department?->public_id" :label="__('companies.members.department')" :hint="__('companies.positions.department_hint')" :options="$departments" :placeholder="__('common.choose_none')" optional />
            <x-ui.textarea name="description" :value="$position?->description" :label="__('companies.catalog.description')" optional maxlength="1000" />
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('common.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('company.positions.index', $company)">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
