<x-layouts.app :title="__('platform.home.title')">
    <x-ui.page-header :title="__('platform.home.title')" :intro="__('platform.home.intro')">
        <x-ui.button :href="route('platform.companies.create')">{{ __('platform.companies.create') }}</x-ui.button>
    </x-ui.page-header>
    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (\App\Enums\CompanyStatus::cases() as $status)
            <x-ui.stat :label="__('platform.navigation.companies').': '.$status->label()" :number="$companies[$status->value] ?? 0" :href="route('platform.companies.index', ['status' => $status->value])" />
        @endforeach
        <x-ui.stat :label="__('platform.home.accounts')" :number="$activeAccounts" />
    </dl>
    @if ($withoutAdmin->isNotEmpty())
        <x-ui.card class="flex flex-col gap-3">
            <h2 class="text-xl leading-7 font-semibold">{{ __('platform.home.without_admin') }}</h2>
            <p class="max-w-[70ch] text-ink-muted">{{ __('platform.home.without_admin_text') }}</p>
            <ul class="divide-y divide-line">
                @foreach ($withoutAdmin as $company)
                    <li><a href="{{ route('platform.companies.administrators.index', $company) }}" class="flex min-h-11 items-center break-words text-primary underline">{{ $company->name }}</a></li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</x-layouts.app>
