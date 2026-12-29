{{-- One break-glass grant with the steps this person may take. $routes is "platform.break-glass" or "company.break-glass". --}}
@php
    $parameters = $routes === 'company.break-glass' ? [$grant->company, $grant] : [$grant];
@endphp

<x-ui.card class="flex flex-col gap-5">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="mr-2 text-xl leading-7 font-semibold break-words">{{ $grant->company->name }}</h2>
        <x-ui.badge :tone="$grant->state()->tone()">{{ $grant->state()->label() }}</x-ui.badge>
        @if ($grant->is_emergency)
            <x-ui.badge tone="danger">{{ __('platform.break_glass.emergency') }}</x-ui.badge>
        @endif
        <x-ui.badge>{{ __('platform.break_glass.read_only') }}</x-ui.badge>
    </div>
    <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="sm:col-span-2 lg:col-span-3"><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.reason') }} ({{ $grant->reason_category->label() }})</dt><dd class="max-w-[70ch] break-words whitespace-pre-line">{{ $grant->reason }}</dd></div>
        <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.requester') }}</dt><dd>{{ $grant->requester->name }}</dd></div>
        <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.areas') }}</dt><dd>{{ $grant->scopes->map->label()->join(', ') }}</dd></div>
        <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.duration') }}</dt><dd class="tabular-nums">{{ $grant->duration_minutes }}</dd></div>
        <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.requested_at') }}</dt><dd><x-ui.time :value="$grant->requested_at" /></dd></div>
        @if ($grant->expires_at)
            <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.expires_at') }}</dt><dd><x-ui.time :value="$grant->expires_at" /></dd></div>
        @endif
        @if ($grant->ended_at)
            <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.ended_at') }}</dt><dd><x-ui.time :value="$grant->ended_at" /></dd></div>
        @endif
        @if ($grant->reference)
            <div><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.reference') }}</dt><dd class="break-words">{{ $grant->reference }}</dd></div>
        @endif
        @if ($grant->review_note)
            <div class="sm:col-span-2 lg:col-span-3"><dt class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.review') }}</dt><dd class="break-words whitespace-pre-line">{{ $grant->review_note }}</dd></div>
        @endif
    </dl>

    @can('decide', $grant)
        <form method="POST" action="{{ route($routes.'.decide', $parameters) }}" class="flex flex-wrap gap-3">
            @csrf
            <x-ui.button type="submit" variant="secondary" name="decision" value="APPROVED">{{ __('platform.break_glass.actions.approve') }}</x-ui.button>
            <x-ui.button type="submit" variant="secondary" name="decision" value="REJECTED">{{ __('platform.break_glass.actions.reject') }}</x-ui.button>
        </form>
    @endcan
    @can('revoke', $grant)
        <form method="POST" action="{{ route($routes.'.revoke', $parameters) }}">
            @csrf
            <x-ui.button type="submit" variant="danger">{{ __('platform.break_glass.actions.revoke') }}</x-ui.button>
        </form>
    @endcan
    @if ($grant->needsReview() && $grant->state() !== \App\Enums\BreakGlassState::Active)
        <x-ui.alert tone="warning">{{ __('platform.break_glass.needs_review') }}</x-ui.alert>
    @endif
    @can('review', $grant)
        <form method="POST" action="{{ route($routes.'.review', $parameters) }}" class="flex max-w-2xl flex-col items-start gap-3">
            @csrf
            <label for="note-{{ $grant->public_id }}" class="font-medium">{{ __('platform.break_glass.fields.review_note') }}</label>
            <textarea id="note-{{ $grant->public_id }}" name="note" rows="3" maxlength="2000" required class="w-full rounded-control border border-line-strong bg-surface px-3 py-2">{{ old('note') }}</textarea>
            <x-ui.button type="submit" variant="secondary">{{ __('platform.break_glass.actions.review') }}</x-ui.button>
        </form>
    @endcan
    {{ $slot ?? '' }}
</x-ui.card>
