<x-layouts.app :title="__('invitations.title')">
    <x-ui.page-header :title="__('invitations.title')" :intro="__('invitations.intro')">
        <x-ui.button :href="route('company.invitations.create', $company)">{{ __('invitations.create') }}</x-ui.button>
    </x-ui.page-header>
    @include('partials.mail-notice')
    <x-ui.error-summary />
    <form method="GET" action="{{ route('company.invitations.index', $company) }}" class="flex flex-wrap items-end gap-3">
        <x-ui.input name="q" type="search" :value="$search" :label="__('invitations.search')" optional maxlength="100" field-class="w-full max-w-md" />
        <x-ui.filter name="state" :label="__('invitations.fields.state')" :all="__('common.all')" :selected="$state?->value" :options="collect(\App\Enums\InvitationState::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" />
        <x-ui.button type="submit" variant="secondary">{{ __('common.apply') }}</x-ui.button>
        @if ($search !== '' || $state)
            <x-ui.button variant="quiet" :href="route('company.invitations.index', $company)">{{ __('common.clear') }}</x-ui.button>
        @endif
    </form>
    @if ($invitations->isEmpty())
        @if ($search !== '' || $state)
            <x-ui.empty-state :title="__('invitations.no_results')" :text="__('common.no_results_hint')" />
        @else
            <x-ui.empty-state :title="__('invitations.empty')" :text="__('invitations.empty_hint')" />
        @endif
    @else
        <x-ui.table :label="__('invitations.title')" :columns="[__('invitations.fields.email'), __('invitations.fields.roles'), __('invitations.fields.state'), __('invitations.fields.sent_at'), __('invitations.fields.expires_at'), __('invitations.fields.invited_by'), __('companies.members.actions')]">
            @foreach ($invitations as $invitation)
                <tr>
                    <th scope="row" class="px-4 py-2 font-medium">{{ $invitation->email }}</th>
                    <td class="px-4 py-2">{{ $invitation->roles->map(fn ($invited) => $invited->role->label())->join(', ') }}</td>
                    <td class="px-4 py-2"><x-ui.badge :tone="$invitation->state()->tone()">{{ $invitation->state()->label() }}</x-ui.badge></td>
                    <td class="px-4 py-2"><x-ui.time :value="$invitation->sent_at" /></td>
                    <td class="px-4 py-2"><x-ui.time :value="$invitation->expires_at" /></td>
                    <td class="px-4 py-2">{{ $invitation->inviter->name }}</td>
                    <td class="px-4 py-2">
                        @if ($invitation->isOpen())
                            @can('manage', $invitation)
                                @include('partials.invitation-actions', ['resend' => route('company.invitations.resend', [$company, $invitation]), 'revoke' => route('company.invitations.revoke', [$company, $invitation])])
                            @else
                                <span class="text-ink-muted">{{ __('invitations.admin_only') }}</span>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        @include('partials.pagination', ['paginator' => $invitations])
    @endif
</x-layouts.app>
