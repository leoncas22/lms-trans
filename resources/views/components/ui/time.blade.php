@props(['value' => null, 'format' => 'D MMM YYYY, HH.mm'])

@php
    $timezone = app(\App\Support\Tenancy\CompanyContext::class)->company()?->timezone ?? config('app.display_timezone');
    $format = app()->isLocale('en') ? str_replace(['HH.mm', '.ss'], ['HH:mm', ':ss'], $format) : $format;
@endphp

@if ($value)
    <time datetime="{{ $value->toIso8601ZuluString() }}" class="whitespace-nowrap tabular-nums">{{ $value->copy()->timezone($timezone)->locale(app()->getLocale())->isoFormat($format) }}</time>
@else
    <span class="text-ink-muted">{{ __('common.never') }}</span>
@endif
