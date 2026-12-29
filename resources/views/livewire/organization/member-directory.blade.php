<div class="flex flex-col gap-4">
    <div aria-live="polite">
        @if ($message !== '')
            <x-ui.alert tone="success">{{ $message }}</x-ui.alert>
        @endif
        @error('membership')
            <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
        @enderror
    </div>

    <x-ui.input name="search" type="search" wire:model.live.debounce.300ms="search" :label="__('companies.members.search')" optional autocomplete="off" field-class="max-w-md" />

    <div class="flex flex-wrap items-end gap-3">
        <x-ui.filter name="department" wire:model.live="department" :label="__('companies.members.department')" :all="__('common.all')" :options="$departments" />
        <x-ui.filter name="position" wire:model.live="position" :label="__('companies.members.position')" :all="__('common.all')" :options="$positions" />
        <x-ui.filter name="account" wire:model.live="account" :label="__('companies.members.account_status')" :all="__('common.all')" :options="__('companies.account_status')" />
        <x-ui.filter name="status" wire:model.live="status" :label="__('companies.members.membership_status')" :all="__('common.all')" :options="__('companies.membership_status')" />
        @if ($isFiltered)
            <x-ui.button variant="quiet" wire:click="clearFilters">{{ __('common.clear') }}</x-ui.button>
        @endif
    </div>

    @if ($members->isEmpty())
        <x-ui.empty-state :title="__('companies.members.no_results')" :text="__('common.no_results_hint')" />
    @else
        <div class="overflow-x-auto rounded-card border border-line bg-surface" wire:loading.delay.class="opacity-60" wire:target="search, department, position, account, status, clearFilters, setPage" tabindex="0" role="region" aria-label="{{ __('companies.members.title') }}">
            <table class="w-full text-left text-sm">
                <thead class="bg-subtle">
                    <tr>
                        @foreach (['name', 'email', 'employee_number', 'department', 'position', 'roles', 'status', 'actions'] as $column)
                            <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">{{ __('companies.members.'.$column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($members as $member)
                        <tr wire:key="member-{{ $member->public_id }}">
                            <th scope="row" class="px-4 py-2 font-medium">
                                <a href="{{ route('company.members.show', [$company, $member]) }}" class="flex min-h-11 items-center text-primary underline">{{ $member->name() }}</a>
                            </th>
                            <td class="px-4 py-2">{{ $member->user->email }}</td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $member->employee_number ?? __('common.none') }}</td>
                            <td class="px-4 py-2">{{ $member->department?->name ?? __('common.none') }}</td>
                            <td class="px-4 py-2">{{ $member->position?->name ?? __('common.none') }}</td>
                            <td class="px-4 py-2">{{ $member->roles->map(fn ($assigned) => $assigned->role->label())->join(', ') ?: __('common.none') }}</td>
                            <td class="px-4 py-2">
                                @include('partials.membership-status')
                                @unless ($member->user->isActive())
                                    <x-ui.badge tone="danger">{{ __('companies.account_status.LOCKED') }}</x-ui.badge>
                                @endunless
                            </td>
                            <td class="px-4 py-2">
                                @can('suspend', $member)
                                    <x-ui.button variant="quiet" class="-mx-4 text-sm" data-dialog-open="suspend-{{ $member->public_id }}">{{ __('companies.members.suspend') }}</x-ui.button>
                                    <x-ui.dialog :id="'suspend-'.$member->public_id" :title="__('companies.members.suspend')">
                                        {{ __('companies.members.suspend_confirm', ['name' => $member->name(), 'company' => $company->name]) }}
                                        <x-slot:action>
                                            <x-ui.button variant="danger" data-dialog-close wire:click="suspend('{{ $member->public_id }}')">{{ __('companies.members.suspend') }}</x-ui.button>
                                        </x-slot:action>
                                    </x-ui.dialog>
                                @elsecan('reactivate', $member)
                                    <x-ui.button variant="quiet" class="-mx-4 text-sm" wire:click="reactivate('{{ $member->public_id }}')" loading="reactivate('{{ $member->public_id }}')">{{ __('companies.members.reactivate') }}</x-ui.button>
                                @else
                                    @if ($member->user_id === auth()->id())
                                        <span class="text-ink-muted">{{ __('companies.members.you') }}</span>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['paginator' => $members, 'live' => true])
    @endif
</div>
