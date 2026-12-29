@php($rows = \App\Support\Audit\AuditDetails::rows($entry))

@if ($rows !== [])
    <dl class="flex flex-col gap-1 text-sm">
        @foreach ($rows as $row)
            <div class="flex flex-wrap gap-x-2">
                <dt class="text-ink-muted">{{ $row['label'] }}:</dt>
                <dd class="min-w-0 break-words">{{ __('audit.change', ['before' => $row['before'], 'after' => $row['after']]) }}</dd>
            </div>
        @endforeach
    </dl>
@endif
