@use('App\Enums\MembershipStatus')

<x-layouts.app :title="__('platform.companies.administrators.title')">
    <x-ui.page-header :title="__('platform.companies.administrators.title')" :intro="__('platform.companies.administrators.intro', ['company' => $company->name])">
        <x-ui.button variant="secondary" :href="route('platform.companies.show', $company)">{{ __('common.back') }}</x-ui.button>
    </x-ui.page-header>
    <x-ui.error-summary />
    @unless ($hasActiveAdmin)
        <x-ui.alert tone="warning">{{ __('platform.companies.no_admin') }}</x-ui.alert>
    @endunless
    @if ($administrators->isNotEmpty())
        <x-ui.table :label="__('platform.companies.administrators.title')" :columns="[__('companies.members.name'), __('companies.members.email'), __('companies.members.status'), __('companies.members.joined'), __('companies.members.actions')]">
            @foreach ($administrators as $member)
                <tr>
                    <th scope="row" class="px-4 py-2 font-medium">{{ $member->name() }}</th>
                    <td class="px-4 py-2">{{ $member->user->email }}</td>
                    <td class="px-4 py-2">
                        @include('partials.membership-status')
                        @unless ($member->user->isActive())
                            <x-ui.badge tone="danger">{{ __('companies.account_status.LOCKED') }}</x-ui.badge>
                        @endunless
                    </td>
                    <td class="px-4 py-2"><x-ui.time :value="$member->joined_at" format="D MMM YYYY" /></td>
                    <td class="px-4 py-2">
                        <div class="-mx-4 flex">
                            @if ($member->status === MembershipStatus::Active)
                                <x-ui.confirm :id="'suspend-'.$member->public_id" class="text-sm" :action="route('platform.companies.administrators.suspend', [$company, $member->public_id])" :label="__('companies.members.suspend')">{{ __('companies.members.suspend_confirm', ['name' => $member->name(), 'company' => $company->name]) }}</x-ui.confirm>
                            @elseif ($member->status === MembershipStatus::Suspended)
                                <x-ui.confirm :id="'reactivate-'.$member->public_id" class="text-sm" variant="primary" :action="route('platform.companies.administrators.reactivate', [$company, $member->public_id])" :label="__('companies.members.reactivate')">{{ __('companies.members.reactivate_confirm', ['name' => $member->name(), 'company' => $company->name]) }}</x-ui.confirm>
                            @endif
                            <x-ui.confirm :id="'revoke-'.$member->public_id" class="text-sm" :action="route('platform.companies.administrators.revoke', [$company, $member->public_id])" :label="__('platform.companies.administrators.revoke')">{{ __('platform.companies.administrators.revoke_confirm', ['name' => $member->name(), 'company' => $company->name]) }}</x-ui.confirm>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
    <x-ui.card class="flex flex-col gap-5">
        <div>
            <h2 class="text-xl leading-7 font-semibold">{{ __('platform.companies.administrators.invite') }}</h2>
            <p class="mt-1 max-w-[70ch] text-ink-muted">{{ __('platform.companies.administrators.invite_intro') }}</p>
        </div>
        @if ($company->isActive())
            @include('partials.mail-notice')
            <form method="POST" action="{{ route('platform.companies.administrators.store', $company) }}" class="flex max-w-2xl flex-col gap-5">
                @csrf
                <x-ui.input name="email" type="email" :label="__('invitations.fields.email')" maxlength="254" autocomplete="off" />
                @include('partials.valid-days')
                <x-ui.button type="submit" class="self-start">{{ __('invitations.send') }}</x-ui.button>
            </form>
        @else
            <x-ui.alert tone="info">{{ __('invitations.errors.company_inactive') }}</x-ui.alert>
        @endif
    </x-ui.card>
    @if ($invitations->isNotEmpty())
        <h2 class="text-xl leading-7 font-semibold">{{ __('platform.companies.administrators.invitations') }}</h2>
        <x-ui.table :label="__('platform.companies.administrators.invitations')" :columns="[__('invitations.fields.email'), __('invitations.fields.state'), __('invitations.fields.sent_at'), __('invitations.fields.expires_at'), __('companies.members.actions')]">
            @foreach ($invitations as $invitation)
                <tr>
                    <th scope="row" class="px-4 py-2 font-medium">{{ $invitation->email }}</th>
                    <td class="px-4 py-2"><x-ui.badge :tone="$invitation->state()->tone()">{{ $invitation->state()->label() }}</x-ui.badge></td>
                    <td class="px-4 py-2"><x-ui.time :value="$invitation->sent_at" /></td>
                    <td class="px-4 py-2"><x-ui.time :value="$invitation->expires_at" /></td>
                    <td class="px-4 py-2">
                        @if ($invitation->isOpen())
                            @include('partials.invitation-actions', ['resend' => route('platform.companies.invitations.resend', [$company, $invitation]), 'revoke' => route('platform.companies.invitations.revoke', [$company, $invitation])])
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
    @include('partials.history', ['title' => __('platform.companies.administrators.history'), 'entries' => $history])
</x-layouts.app>
