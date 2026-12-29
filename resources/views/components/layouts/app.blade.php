@props(['title'])

@php
    $context = app(\App\Support\Tenancy\CompanyContext::class);
    $company = $context->isWritable() ? $context->company() : null;
    $isPlatform = request()->routeIs('platform.*');

    $links = match (true) {
        $company !== null => array_filter([
            [route('company.home', $company), __('companies.navigation.home'), 'company.home', 'home'],
            Gate::allows('viewAny', \App\Models\CompanyMembership::class) ? [route('company.members.index', $company), __('companies.navigation.members'), 'company.members.*', 'users'] : null,
            Gate::allows('viewAny', \App\Models\Invitation::class) ? [route('company.invitations.index', $company), __('companies.navigation.invitations'), 'company.invitations.*', 'envelope'] : null,
            Gate::allows('viewAny', \App\Models\Department::class) ? [route('company.departments.index', $company), __('companies.navigation.departments'), 'company.departments.*', 'squares'] : null,
            Gate::allows('viewAny', \App\Models\Position::class) ? [route('company.positions.index', $company), __('companies.navigation.positions'), 'company.positions.*', 'briefcase'] : null,
            Gate::allows('viewAny', \App\Models\AuditLog::class) ? [route('company.audit.index', $company), __('companies.navigation.audit'), 'company.audit.*', 'document'] : null,
            Gate::allows('viewAny', \App\Models\BreakGlassGrant::class) ? [route('company.break-glass.index', $company), __('companies.navigation.break_glass'), 'company.break-glass.*', 'lock'] : null,
        ]),
        $isPlatform => [
            [route('platform.home'), __('platform.navigation.home'), 'platform.home', 'home'],
            [route('platform.companies.index'), __('platform.navigation.companies'), 'platform.companies.*', 'building'],
            [route('platform.accounts'), __('platform.navigation.accounts'), 'platform.accounts', 'users'],
            [route('platform.break-glass.index'), __('platform.navigation.break_glass'), 'platform.break-glass.*', 'lock'],
        ],
        default => [
            [route('home'), __('companies.navigation.home'), 'home', 'home'],
            [route('account.profile'), __('account.navigation.profile'), 'account.profile', 'user'],
            [route('account.security'), __('account.navigation.security'), 'account.security', 'shield'],
        ],
    };
@endphp

<x-layouts.base :title="$company ? $title.' · '.$company->name : $title">
    <div class="lg:grid lg:min-h-dvh lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="hidden bg-sidebar lg:block">
            <div class="sticky top-0 flex max-h-dvh flex-col gap-6 overflow-y-auto p-4">
                @include('partials.workspace')
                <nav aria-label="{{ __('common.main_navigation') }}">@include('partials.navigation')</nav>
            </div>
        </aside>
        <div class="min-w-0">
            <header class="border-b border-line bg-surface">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 px-4 py-2 md:px-6 lg:justify-end lg:px-8">
                    <div class="flex min-w-0 basis-full items-center gap-2 sm:flex-1 sm:basis-0 lg:hidden">
                        <button type="button" data-dialog-open="menu" aria-haspopup="dialog" class="-ml-2 flex min-h-11 items-center gap-2 rounded-control px-2 font-medium hover:bg-subtle">
                            <x-ui.icon name="menu" /> {{ __('common.menu') }}
                        </button>
                        <span class="min-w-0 truncate font-semibold">{{ $company?->name ?? ($isPlatform ? __('platform.name') : config('app.name')) }}</span>
                    </div>
                    <div class="flex flex-wrap items-center">
                        <x-ui.language-switcher />
                        <a href="{{ route('account.profile') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif class="flex min-h-11 items-center px-2 text-sm underline-offset-4 sm:px-3 hover:underline aria-[current=page]:font-semibold">{{ __('common.account') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="min-h-11 px-2 text-sm sm:px-3 underline-offset-4 hover:underline">{{ __('auth.logout') }}</button>
                        </form>
                    </div>
                </div>
            </header>
            <main id="content" tabindex="-1" class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-6 outline-none md:px-6 lg:px-8 lg:py-8">
                <x-ui.flash />
                {{ $slot }}
            </main>
        </div>
    </div>
    <dialog id="menu" aria-label="{{ __('common.main_navigation') }}" class="m-0 h-dvh max-h-none w-[min(20rem,calc(100vw-3rem))] max-w-none bg-sidebar p-4 text-sidebar-ink lg:hidden">
        <div class="flex flex-col gap-4">
            <button type="button" data-dialog-close class="flex min-h-11 items-center gap-2 self-end rounded-control px-2 text-sm hover:text-surface">
                <x-ui.icon name="close" /> {{ __('common.close') }}
            </button>
            @include('partials.workspace')
            <nav aria-label="{{ __('common.main_navigation') }}">@include('partials.navigation')</nav>
        </div>
    </dialog>
</x-layouts.base>
