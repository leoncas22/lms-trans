<div class="-mx-4 flex">
    <x-ui.confirm :id="'resend-'.$invitation->public_id" class="text-sm" variant="primary" :action="$resend" :label="__('invitations.resend')">{{ __('invitations.resend_confirm', ['email' => $invitation->email]) }}</x-ui.confirm>
    <x-ui.confirm :id="'revoke-invitation-'.$invitation->public_id" class="text-sm" :action="$revoke" :label="__('invitations.revoke')">{{ __('invitations.revoke_confirm', ['email' => $invitation->email]) }}</x-ui.confirm>
</div>
