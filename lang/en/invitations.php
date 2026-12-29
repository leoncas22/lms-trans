<?php

return [
    'title' => 'Invitations',
    'intro' => 'Invite people to this company. A new account is created only when the invitation is accepted.',
    'create' => 'Invite someone',
    'create_intro' => 'The link goes to this address and works only for its owner.',
    'search' => 'Search email address',
    'empty' => 'No invitations yet',
    'empty_hint' => 'Invite the first person to start filling this company.',
    'no_results' => 'No invitations match.',
    'admin_only' => 'Managed by a super admin',
    'employment' => 'Employment data',
    'send' => 'Send invitation',
    'resend' => 'Resend',
    'resend_confirm' => 'Send a new link to :email? The old link stops working.',
    'revoke' => 'Revoke',
    'revoke_confirm' => 'Revoke the invitation for :email? Its link stops working at once.',
    'days' => ':count day|:count days',

    'states' => [
        'PENDING' => 'Pending',
        'EXPIRED' => 'Expired',
        'ACCEPTED' => 'Accepted',
        'REVOKED' => 'Revoked',
    ],

    'fields' => [
        'email' => 'Email address',
        'roles' => 'Roles',
        'state' => 'Status',
        'sent_at' => 'Sent',
        'expires_at' => 'Valid until',
        'valid_days' => 'Valid for',
        'invited_by' => 'Invited by',
    ],

    'flash' => [
        'created' => 'The invitation for :email has been created.',
        'resent' => 'A new link for :email has been created.',
        'revoked' => 'The invitation for :email has been revoked.',
    ],

    'errors' => [
        'closed' => 'This invitation has already been accepted or revoked.',
        'company_inactive' => 'This company is not active, so nobody can be invited.',
        'already_invited' => 'This address already has an open invitation. Resend or revoke that one.',
        'platform_account' => 'A platform account cannot become a member of a company.',
        'suspended_member' => 'This person\'s membership is suspended. Reactivate the membership instead.',
        'already_member' => 'This person is already a member of the company.',
    ],

    'local_mail' => [
        'title' => 'Emails are not sent out yet',
        'text' => 'No mail server is set up. Emails are only written to storage/logs/mail.log on this computer, including the links in them.',
    ],

    'accept' => [
        'title' => 'Invitation to :company',
        'intro' => 'This invitation is for :email.',
        'roles' => 'Your roles',
        'register' => 'Create account and join',
        'register_intro' => 'Enter your name and choose a password. This invitation has already verified your email address.',
        'sign_in' => 'Sign in to accept',
        'sign_in_intro' => 'This address already has an account. Sign in with it, then accept the invitation.',
        'accept' => 'Accept invitation',
        'accept_intro' => 'Your account and password stay the same.',
        'done' => 'Welcome. You are now a member of the company.',
        'other_account' => [
            'title' => 'You are signed in with another account',
            'text' => 'This invitation is for :email, but you are signed in as :current. Sign out, then open the link in the invitation email again.',
        ],
        'states' => [
            'INVALID' => [
                'title' => 'Invitation not found',
                'text' => 'This link is incomplete or has been replaced by a newer one. Open the latest invitation email.',
            ],
            'EXPIRED' => [
                'title' => 'Invitation has expired',
                'text' => 'Ask the company administrator for a new invitation.',
            ],
            'REVOKED' => [
                'title' => 'Invitation has been revoked',
                'text' => 'Contact the company administrator if you think this is a mistake.',
            ],
            'ACCEPTED' => [
                'title' => 'Invitation has already been used',
                'text' => 'Each invitation works once. Sign in with your account.',
            ],
            'INACTIVE' => [
                'title' => 'Company is not active',
                'text' => 'This invitation cannot be accepted now. Contact the company administrator.',
            ],
        ],
        'errors' => [
            'not_usable' => 'This invitation can no longer be used. Open the latest invitation email or ask for a new one.',
            'company_inactive' => 'This company is not active.',
            'account_exists' => 'This address already has an account. Sign in to accept the invitation.',
            'other_account' => 'This invitation is for another email address.',
            'platform_account' => 'A platform account cannot become a member of a company.',
            'suspended_member' => 'Your membership is suspended. Contact the company administrator.',
        ],
    ],

];
