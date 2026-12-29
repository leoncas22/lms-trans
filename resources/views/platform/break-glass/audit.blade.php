<x-layouts.break-glass :title="__('platform.break_glass.areas.AUDIT')" :$grant>
    @if ($entries->isEmpty())
        <x-ui.card><p>{{ __('platform.audit.empty') }}</p></x-ui.card>
    @else
        <div class="overflow-x-auto rounded-card border border-line bg-surface" tabindex="0" role="region" aria-label="{{ __('platform.break_glass.areas.AUDIT') }}">
            <table class="w-full text-left text-sm">
                <thead class="bg-subtle">
                    <tr>
                        @foreach (['time', 'event', 'actor'] as $column)
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('platform.audit.'.$column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($entries as $entry)
                        <tr>
                            <td class="px-4 py-3"><x-ui.time :value="$entry->created_at" /></td>
                            <td class="px-4 py-3">{{ $entry->event->label() }}</td>
                            <td class="px-4 py-3">{{ $entry->actor?->name ?? __('platform.audit.system') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['paginator' => $entries])
    @endif
</x-layouts.break-glass>
