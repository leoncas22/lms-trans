{{-- Works for Blade pages and, with $live, for Livewire components. --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('pagination.label') }}" class="flex flex-wrap items-center justify-between gap-3">
        @if (method_exists($paginator, 'total'))
            <p class="text-sm text-ink-muted tabular-nums">{{ __('pagination.range', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>
        @endif
        <div class="flex gap-3">
            @foreach ([['previous', ! $paginator->onFirstPage(), $paginator->previousPageUrl(), $paginator->currentPage() - 1], ['next', $paginator->hasMorePages(), $paginator->nextPageUrl(), $paginator->currentPage() + 1]] as [$direction, $available, $url, $page])
                @if ($available && ($live ?? false))
                    <x-ui.button variant="secondary" wire:click="setPage({{ $page }})">{{ __('pagination.'.$direction) }}</x-ui.button>
                @elseif ($available)
                    <x-ui.button variant="secondary" :href="$url">{{ __('pagination.'.$direction) }}</x-ui.button>
                @endif
            @endforeach
        </div>
    </nav>
@endif
