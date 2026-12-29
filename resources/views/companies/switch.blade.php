<x-layouts.app :title="__('companies.switch.title')">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        <x-ui.page-header :title="__('companies.switch.title')" :intro="$current
            ? __('companies.switch.question', ['current' => $current->name, 'target' => $target->name])
            : __('companies.switch.question_none', ['target' => $target->name])" />
        <div class="flex flex-wrap gap-3">
            <form method="POST" action="{{ route('companies.select', $target) }}">
                @csrf
                <x-ui.button type="submit" variant="secondary">{{ __('companies.switch.confirm', ['company' => $target->name]) }}</x-ui.button>
            </form>
            @if ($current)
                <x-ui.button variant="secondary" :href="route('company.home', $current)">{{ __('companies.switch.stay', ['company' => $current->name]) }}</x-ui.button>
            @else
                <x-ui.button variant="secondary" :href="route('companies.index')">{{ __('companies.switch.choose') }}</x-ui.button>
            @endif
        </div>
    </div>
</x-layouts.app>
