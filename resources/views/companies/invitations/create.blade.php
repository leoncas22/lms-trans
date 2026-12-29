<x-layouts.app :title="__('invitations.create')">
    <x-ui.page-header :title="__('invitations.create')" :intro="__('invitations.create_intro')" />
    @include('partials.mail-notice')
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ route('company.invitations.store', $company) }}" class="flex flex-col gap-5">
            @csrf
            <x-ui.input name="email" type="email" :label="__('invitations.fields.email')" maxlength="254" autocomplete="off" />
            @include('partials.role-choices', ['chosen' => [\App\Enums\CompanyRole::Employee->value]])
            @include('partials.valid-days')
            <h2 class="border-t border-line pt-5 text-xl leading-7 font-semibold">{{ __('invitations.employment') }}</h2>
            @include('partials.employment-fields', ['member' => null])
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('invitations.send') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('company.invitations.index', $company)">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
