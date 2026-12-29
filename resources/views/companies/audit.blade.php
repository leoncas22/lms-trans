<x-layouts.app :title="__('audit.title')">
    <x-ui.page-header :title="__('audit.title')" :intro="__('audit.intro')" />
    <form method="GET" action="{{ route('company.audit.index', $company) }}" class="flex flex-wrap items-end gap-3">
        <x-ui.input name="q" type="search" :value="$filters['q']" :label="__('audit.search')" optional maxlength="100" field-class="w-full" />
        <x-ui.filter name="event" :label="__('audit.columns.event')" :all="__('common.all')" :selected="$filters['event']" :options="$events" />
        <x-ui.filter name="actor" :label="__('audit.columns.actor')" :all="__('common.all')" :selected="$filters['actor']" :options="$actors" />
        @foreach (['from', 'to'] as $edge)
            <div class="flex min-w-40 flex-1 flex-col gap-1.5 sm:max-w-60">
                <label for="{{ $edge }}" class="font-medium">{{ __('audit.columns.'.$edge) }}</label>
                <input id="{{ $edge }}" name="{{ $edge }}" type="date" value="{{ $filters[$edge] }}" class="min-h-11 w-full rounded-control border border-line-strong bg-surface px-3 text-base" />
            </div>
        @endforeach
        <x-ui.button type="submit" variant="secondary">{{ __('common.apply') }}</x-ui.button>
        @if ($isFiltered)
            <x-ui.button variant="quiet" :href="route('company.audit.index', $company)">{{ __('common.clear') }}</x-ui.button>
        @endif
    </form>
    @if ($entries->isEmpty())
        <x-ui.empty-state :title="$isFiltered ? __('audit.no_results') : __('audit.empty')" :text="$isFiltered ? __('common.no_results_hint') : null" />
    @else
        <x-ui.table :label="__('audit.title')" :columns="[__('audit.columns.time'), __('audit.columns.event'), __('audit.columns.actor'), __('audit.columns.subject'), __('audit.details')]">
            @foreach ($entries as $entry)
                <tr>
                    <td class="px-4 py-2"><x-ui.time :value="$entry->created_at" /></td>
                    <th scope="row" class="px-4 py-2 font-medium">{{ $entry->event->label() }}</th>
                    <td class="px-4 py-2">{{ $entry->actor?->name ?? __('audit.system') }}</td>
                    <td class="px-4 py-2">{{ $entry->subjectName() ?? __('common.none') }}</td>
                    <td class="px-4 py-2">
                        {{-- The browser keeps these ids to itself. The position on the page is enough, so no database number appears. --}}
                        <x-ui.button variant="quiet" class="-mx-4 text-sm" data-dialog-open="entry-{{ $loop->index }}" aria-label="{{ __('audit.details_of', ['event' => $entry->event->label()]) }}">{{ __('audit.details') }}</x-ui.button>
                        <x-ui.dialog :id="'entry-'.$loop->index" :title="$entry->event->label()" :cancel="__('common.close')">
                            <dl class="flex flex-col gap-3">
                                <x-ui.detail :label="__('audit.columns.time')"><x-ui.time :value="$entry->created_at" format="D MMM YYYY, HH.mm.ss" /></x-ui.detail>
                                <x-ui.detail :label="__('audit.columns.actor')">{{ $entry->actor?->name ?? __('audit.system') }}</x-ui.detail>
                                <x-ui.detail :label="__('audit.columns.subject')">{{ $entry->subjectName() ?? __('common.none') }}</x-ui.detail>
                                @if ($entry->ip_address && in_array($entry->actor_id, $colleagues, true))
                                    <x-ui.detail :label="__('audit.columns.ip')">{{ $entry->ip_address }}</x-ui.detail>
                                @endif
                            </dl>
                            <div class="mt-4">@include('partials.audit-changes')</div>
                        </x-ui.dialog>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        @include('partials.pagination', ['paginator' => $entries])
    @endif
</x-layouts.app>
