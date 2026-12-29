<x-layouts.app :title="__('platform.companies.create')">
    <x-ui.page-header :title="__('platform.companies.create')" :intro="__('platform.companies.create_intro')" />
    @include('partials.mail-notice')
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ route('platform.companies.store') }}" class="flex flex-col gap-5">
            @csrf
            @include('platform.companies.fields', ['company' => null])
            <x-ui.input name="admin_email" type="email" :label="__('platform.companies.fields.admin_email')" :hint="__('platform.companies.fields.admin_email_hint')" optional maxlength="254" autocomplete="off" field-class="border-t border-line pt-5" />
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('platform.companies.create') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('platform.companies.index')">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
