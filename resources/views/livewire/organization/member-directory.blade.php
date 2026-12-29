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

    @if ($members->isEmpty())
        <x-ui.card><p>{{ __('companies.members.no_results') }}</p></x-ui.card>
    @else
        <div class="overflow-x-auto rounded-card border border-line bg-surface" wire:loading.delay.class="opacity-60" wire:target="search, setPage" tabindex="0" role="region" aria-label="{{ __('companies.members.title') }}">
            <table class="w-full text-left text-sm">
                <thead class="bg-subtle">
                    <tr>
                        @foreach (['name', 'email', 'roles', 'status', 'actions'] as $column)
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
                            <td class="px-4 py-2">{{ $member->roles->map(fn ($assigned) => $assigned->role->label())->join(', ') ?: __('common.none') }}</td>
                            <td class="px-4 py-2">@include('partials.membership-status')</td>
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
