{{-- Shown while no real mail server is set up, so nobody waits for an email that cannot arrive. --}}
@if (in_array(config('mail.default'), ['log', 'array'], true))
    <x-ui.alert tone="info">
        <p class="font-semibold">{{ __('invitations.local_mail.title') }}</p>
        <p>{{ __('invitations.local_mail.text') }}</p>
    </x-ui.alert>
@endif
