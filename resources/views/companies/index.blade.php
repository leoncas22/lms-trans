<x-layouts.app :title="__('companies.select.title')">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        @if ($memberships->isEmpty())
            <x-ui.page-header :title="__('companies.none.title')" :intro="__('companies.none.text')" />
        @else
            <x-ui.page-header :title="__('companies.select.title')" :intro="__('companies.select.intro')" />
            <ul class="flex flex-col gap-3">
                @foreach ($memberships as $membership)
                    <li>
                        <form method="POST" action="{{ route('companies.select', $membership->company) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-4 rounded-card border border-line-strong bg-surface p-4 text-left transition-colors duration-150 hover:border-primary hover:bg-subtle">
                                <x-ui.icon name="building" class="text-ink-muted" />
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold break-words">{{ $membership->company->name }}</span>
                                    <span class="block text-sm text-ink-muted">{{ $membership->roles->map(fn ($assigned) => $assigned->role->label())->join(', ') }}</span>
                                </span>
                                @if ($membership->id === $activeMembershipId)
                                    <x-ui.badge tone="info">{{ __('companies.select.active') }}</x-ui.badge>
                                @endif
                                <x-ui.icon name="chevron-right" class="text-ink-muted" />
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.app>
