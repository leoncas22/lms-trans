<x-layouts.app :title="__('platform.break_glass.title')">
    <x-ui.page-header :title="__('platform.break_glass.title')" :intro="__('platform.break_glass.company_intro')" />
    <x-ui.error-summary />
    @forelse ($grants as $grant)
        @include('partials.grant', ['routes' => 'company.break-glass'])
    @empty
        <x-ui.card><p>{{ __('platform.break_glass.empty') }}</p></x-ui.card>
    @endforelse
    @include('partials.pagination', ['paginator' => $grants])
</x-layouts.app>
