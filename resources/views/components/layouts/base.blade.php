@props(['title'])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <title>{{ $title }} · {{ config('app.name') }}</title>
        {{ $head ?? '' }}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body data-page-expired="{{ __('common.page_expired') }}" class="min-h-dvh bg-canvas font-sans text-base text-ink antialiased">
        <a href="#content" class="sr-only z-10 rounded-control bg-surface px-4 py-3 font-semibold text-primary focus:not-sr-only focus:fixed focus:top-2 focus:left-2">{{ __('common.skip_to_content') }}</a>
        {{ $slot }}
    </body>
</html>
