<x-layouts.app :title="__('platform.break_glass.title')">
    <x-ui.page-header :title="__('platform.break_glass.title')" :intro="__('platform.break_glass.intro')">
        <x-ui.button :href="route('platform.break-glass.create')">{{ __('platform.break_glass.new') }}</x-ui.button>
    </x-ui.page-header>
    @if ($grants->isEmpty())
        <x-ui.card><p>{{ __('platform.break_glass.empty') }}</p></x-ui.card>
    @else
        <div class="overflow-x-auto rounded-card border border-line bg-surface" tabindex="0" role="region" aria-label="{{ __('platform.break_glass.title') }}">
            <table class="w-full text-left text-sm">
                <thead class="bg-subtle">
                    <tr>
                        @foreach (['company', 'requester', 'category', 'requested_at', 'status'] as $column)
                            <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">{{ __('platform.break_glass.fields.'.$column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($grants as $grant)
                        <tr>
                            <th scope="row" class="px-4 py-2 font-medium"><a href="{{ route('platform.break-glass.show', $grant) }}" class="flex min-h-11 items-center text-primary underline">{{ $grant->company->name }}</a></th>
                            <td class="px-4 py-2">{{ $grant->requester->name }}</td>
                            <td class="px-4 py-2">{{ $grant->reason_category->label() }}</td>
                            <td class="px-4 py-2"><x-ui.time :value="$grant->requested_at" /></td>
                            <td class="px-4 py-2"><x-ui.badge :tone="$grant->state()->tone()">{{ $grant->state()->label() }}</x-ui.badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['paginator' => $grants])
    @endif
</x-layouts.app>
