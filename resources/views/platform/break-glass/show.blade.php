<x-layouts.app :title="__('platform.break_glass.title')">
    <x-ui.page-header :title="__('platform.break_glass.title')" />
    <x-ui.error-summary />
    @include('partials.grant', ['routes' => 'platform.break-glass'])

    @if ($grant->state() === \App\Enums\BreakGlassState::Requested && Gate::denies('decide', $grant))
        <x-ui.alert tone="info">{{ app(\App\Queries\Organization\ActiveCompanyAdmins::class)->exist($grant->company_id) ? __('platform.break_glass.waiting_for_company') : __('platform.break_glass.waiting_for_colleague') }}</x-ui.alert>
    @endif

    @can('start', $grant)
        <x-ui.card class="w-full max-w-2xl">
            <form method="POST" action="{{ route('platform.break-glass.start', $grant) }}" class="flex flex-col gap-5">
                @csrf
                @include('partials.confirm-identity')
                <x-ui.button type="submit" class="self-start">{{ __('platform.break_glass.actions.start') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endcan

    @can('end', $grant)
        <div class="flex flex-wrap gap-3">
            @foreach ($grant->scopes as $area)
                <x-ui.button :href="route('platform.break-glass.'.strtolower($area->value), $grant)">{{ $area->label() }}</x-ui.button>
            @endforeach
            <form method="POST" action="{{ route('platform.break-glass.end', $grant) }}">
                @csrf
                <x-ui.button type="submit" variant="secondary">{{ __('platform.break_glass.actions.end') }}</x-ui.button>
            </form>
        </div>
    @endcan
</x-layouts.app>
