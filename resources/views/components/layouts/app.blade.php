@props(['title'])

@php
    $context = app(\App\Support\Tenancy\CompanyContext::class);
    $company = $context->isWritable() ? $context->company() : null;
    $isPlatform = request()->routeIs('platform.*');

    $links = match (true) {
        $company !== null => array_filter([
            [route('company.home', $company), __('companies.navigation.home'), 'company.home'],
            Gate::allows('viewAny', \App\Models\CompanyMembership::class) ? [route('company.members.index', $company), __('companies.navigation.members'), 'company.members.*'] : null,
            Gate::allows('viewAny', \App\Models\BreakGlassGrant::class) ? [route('company.break-glass.index', $company), __('companies.navigation.break_glass'), 'company.break-glass.*'] : null,
        ]),
        $isPlatform => [
            [route('platform.home'), __('platform.navigation.home'), 'platform.home'],
            [route('platform.accounts'), __('platform.navigation.accounts'), 'platform.accounts'],
            [route('platform.break-glass.index'), __('platform.navigation.break_glass'), 'platform.break-glass.*'],
        ],
        default => [],
    };
@endphp

<x-layouts.base :title="$company ? $title.' · '.$company->name : $title">
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-2 md:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('home') }}" class="font-semibold">{{ config('app.name') }}</a>
                <span aria-hidden="true" class="text-line-strong">/</span>
                @if ($company)
                    <span class="min-w-0 font-medium break-words">{{ $company->name }}</span>
                    <a href="{{ route('companies.index') }}" class="flex min-h-11 items-center text-sm whitespace-nowrap text-primary underline">{{ __('companies.navigation.change') }}</a>
                @elseif ($isPlatform)
                    <span class="font-medium">{{ __('platform.name') }}</span>
                @else
                    <a href="{{ route('home') }}" class="flex min-h-11 items-center text-sm text-primary underline">{{ __('companies.navigation.home') }}</a>
                @endif
            </div>
            <div class="flex flex-wrap items-center">
                <x-ui.language-switcher />
                <a href="{{ route('account.security') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif class="flex min-h-11 items-center px-2 text-sm underline-offset-4 sm:px-3 hover:underline aria-[current=page]:font-semibold">{{ __('common.account') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 px-2 text-sm sm:px-3 underline-offset-4 hover:underline">{{ __('auth.logout') }}</button>
                </form>
            </div>
        </div>
        @if ($links !== [])
            <nav aria-label="{{ __('common.main_navigation') }}" class="mx-auto max-w-7xl overflow-x-auto px-4 md:px-6 lg:px-8">
                <ul class="flex gap-6">
                    @foreach ($links as [$url, $label, $pattern])
                        <li>
                            <a href="{{ $url }}" @if (request()->routeIs($pattern)) aria-current="page" @endif class="flex min-h-11 items-center border-b-2 border-transparent whitespace-nowrap text-ink-muted hover:text-ink aria-[current=page]:border-primary aria-[current=page]:font-semibold aria-[current=page]:text-ink">{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </header>
    <main id="content" tabindex="-1" class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-6 outline-none md:px-6 lg:px-8 lg:py-8">
        <x-ui.flash />
        {{ $slot }}
    </main>
</x-layouts.base>
