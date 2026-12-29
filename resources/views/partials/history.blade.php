{{-- Audit entries as a list, with the difference below each one. --}}
<x-ui.card class="flex flex-col gap-4">
    <h2 class="text-xl leading-7 font-semibold">{{ $title }}</h2>
    @if ($entries->isEmpty())
        <p class="text-ink-muted">{{ __('audit.empty') }}</p>
    @else
        <ol class="divide-y divide-line">
            @foreach ($entries as $entry)
                <li class="flex flex-col gap-1 py-3">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <span class="font-medium">{{ $entry->event->label() }}</span>
                        <span class="text-sm text-ink-muted"><x-ui.time :value="$entry->created_at" /> · {{ $entry->actor?->name ?? __('audit.system') }}</span>
                    </div>
                    @include('partials.audit-changes')
                </li>
            @endforeach
        </ol>
        @include('partials.pagination', ['paginator' => $entries])
    @endif
</x-ui.card>
