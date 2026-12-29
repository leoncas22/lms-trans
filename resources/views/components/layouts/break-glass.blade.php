@props(['title', 'grant'])

{{-- Company data for a super admin. No company menu, no Livewire, and a banner that is always visible. --}}
<x-layouts.base :title="$title.' · '.$grant->company->name">
    <div role="region" aria-label="{{ __('platform.break_glass.title') }}" class="sticky top-0 z-10 border-b border-warning-ink bg-warning-soft text-warning-ink">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-6 lg:px-8">
            <div class="flex min-w-0 items-start gap-3">
                <x-ui.icon name="warning" class="mt-0.5" />
                <div class="min-w-0">
                    <p class="font-semibold">{{ __('platform.break_glass.banner', ['company' => $grant->company->name, 'time' => $grant->expires_at->copy()->timezone($grant->company->timezone)->format('H:i T')]) }}</p>
                    <p class="text-sm">{{ __('platform.break_glass.read_only') }} · {{ $grant->scopes->map->label()->join(', ') }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('platform.break-glass.end', $grant) }}">
                @csrf
                <x-ui.button type="submit" variant="secondary">{{ __('platform.break_glass.actions.end') }}</x-ui.button>
            </form>
        </div>
    </div>
    <main id="content" tabindex="-1" class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-6 outline-none md:px-6 lg:px-8">
        <x-ui.page-header :$title>
            <nav aria-label="{{ __('platform.break_glass.fields.areas') }}" class="flex gap-4">
                <a href="{{ route('platform.break-glass.show', $grant) }}" class="flex min-h-11 items-center text-primary underline">{{ __('common.back') }}</a>
                @foreach ($grant->scopes as $area)
                    <a href="{{ route('platform.break-glass.'.strtolower($area->value), $grant) }}" @if (request()->routeIs('platform.break-glass.'.strtolower($area->value))) aria-current="page" @endif class="flex min-h-11 items-center text-primary underline aria-[current=page]:font-semibold aria-[current=page]:text-ink aria-[current=page]:no-underline">{{ $area->label() }}</a>
                @endforeach
            </nav>
        </x-ui.page-header>
        {{ $slot }}
    </main>
</x-layouts.base>
