<x-layouts.app :title="$department ? __('companies.departments.edit') : __('companies.departments.create')">
    <x-ui.page-header :title="$department ? __('companies.departments.edit') : __('companies.departments.create')" :intro="$department?->name" />
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ $department ? route('company.departments.update', [$company, $department]) : route('company.departments.store', $company) }}" class="flex flex-col gap-5">
            @csrf
            @if ($department)
                @method('PUT')
            @endif
            <x-ui.input name="name" :value="$department?->name" :label="__('companies.catalog.name')" maxlength="255" autocomplete="off" />
            <x-ui.input name="department_code" :value="$department?->code" :label="__('companies.catalog.code')" :hint="__('companies.catalog.code_hint')" maxlength="20" autocomplete="off" class="uppercase" />
            <x-ui.textarea name="description" :value="$department?->description" :label="__('companies.catalog.description')" optional maxlength="1000" />
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('common.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('company.departments.index', $company)">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
