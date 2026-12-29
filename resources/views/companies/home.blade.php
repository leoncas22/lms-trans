<x-layouts.app :title="__('companies.home.title')">
    <x-ui.page-header :title="__('companies.home.welcome', ['name' => $membership->name()])" :intro="__('companies.home.intro')" />
    @if ($grantsToDecide > 0)
        <x-ui.alert tone="warning">
            <p>{{ trans_choice('companies.home.grants_waiting', $grantsToDecide) }}</p>
            <a href="{{ route('company.break-glass.index', $membership->company) }}" class="flex min-h-11 items-center self-start font-semibold underline">{{ __('companies.home.open_grants') }}</a>
        </x-ui.alert>
    @endif
    <x-ui.card class="flex flex-col items-start gap-3">
        <h2 class="text-xl leading-7 font-semibold">{{ __('companies.home.your_roles') }}</h2>
        <ul class="flex flex-wrap gap-2">
            @foreach ($membership->roles as $assigned)
                <li><x-ui.badge tone="info">{{ $assigned->role->label() }}</x-ui.badge></li>
            @endforeach
        </ul>
        <a href="{{ route('company.members.show', [$membership->company, $membership]) }}" class="flex min-h-11 items-center text-primary underline">{{ __('companies.home.my_membership') }}</a>
    </x-ui.card>
</x-layouts.app>
