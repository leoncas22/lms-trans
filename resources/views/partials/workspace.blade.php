{{-- Which company or area this is. The first thing in the sidebar and in the drawer. --}}
<div class="flex min-w-0 flex-col gap-2">
    <a href="{{ route('home') }}" class="flex min-h-11 items-center text-sm font-semibold text-sidebar-ink hover:text-surface">{{ config('app.name') }}</a>
    @if ($company)
        @if ($company->logo_path)
            <img src="{{ route('company.logo', $company) }}" alt="" class="h-12 max-w-full self-start rounded-control bg-surface object-contain p-1" />
        @endif
        <p class="text-lg leading-6 font-semibold break-words text-surface">{{ $company->name }}</p>
        <a href="{{ route('companies.index') }}" class="flex min-h-11 items-center self-start text-sm text-sidebar-ink underline hover:text-surface">{{ __('companies.navigation.change') }}</a>
    @elseif ($isPlatform)
        <p class="text-lg leading-6 font-semibold text-surface">{{ __('platform.name') }}</p>
    @endif
</div>
