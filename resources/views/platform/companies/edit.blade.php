<x-layouts.app :title="__('platform.companies.edit')">
    <x-ui.page-header :title="__('platform.companies.edit')" :intro="$company->name" />
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ route('platform.companies.update', $company) }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            @include('platform.companies.fields')
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('common.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('platform.companies.show', $company)">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
    <x-ui.card class="flex w-full max-w-2xl flex-col gap-5">
        <h2 class="text-xl leading-7 font-semibold">{{ __('platform.companies.logo.title') }}</h2>
        @if ($company->logo_path)
            <img src="{{ route('platform.companies.logo', $company) }}" alt="{{ __('platform.companies.logo.alt', ['name' => $company->name]) }}" class="h-24 max-w-full self-start rounded-control border border-line object-contain p-2" />
        @endif
        <form method="POST" action="{{ route('platform.companies.logo.store', $company) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
            @csrf
            <x-ui.input name="logo" type="file" :label="__('platform.companies.logo.file')" :hint="__('platform.companies.logo.hint')" accept="image/png,image/jpeg,image/webp" />
            <x-ui.button type="submit" variant="secondary" class="self-start">{{ __('platform.companies.logo.upload') }}</x-ui.button>
        </form>
        @if ($company->logo_path)
            <div>
                <x-ui.confirm id="remove-logo" method="DELETE" :action="route('platform.companies.logo.destroy', $company)" :label="__('platform.companies.logo.remove')" class="-mx-4">{{ __('platform.companies.logo.remove_confirm') }}</x-ui.confirm>
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
