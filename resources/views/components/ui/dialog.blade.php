@props(['id', 'title', 'cancel' => null, 'action' => null])

{{-- Native dialog: the browser keeps focus inside and returns it to the opener. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-card bg-surface p-6 text-left text-base font-normal whitespace-normal text-ink shadow-xl">
    <h2 id="{{ $id }}-title" class="text-xl leading-7 font-semibold">{{ $title }}</h2>
    <div class="mt-2 text-ink-muted">{{ $slot }}</div>
    <div class="mt-6 flex flex-wrap justify-end gap-3">
        <x-ui.button variant="secondary" data-dialog-close>{{ $cancel ?? __('common.cancel') }}</x-ui.button>
        {{ $action }}
    </div>
</dialog>
