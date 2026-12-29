<?php

return [

    'greeting' => 'Hello :name,',
    'salutation' => 'Thank you.',

    'reset' => [
        'subject' => 'Create a new password',
        'intro' => 'We received a request to change the password of your account.',
        'action' => 'Create a new password',
        'expires' => 'This link is valid for :minutes minutes.',
        'ignore' => 'If you did not ask for this, ignore this email. Your password has not changed.',
    ],

    'verify' => [
        'subject' => 'Verify your email address',
        'intro' => 'Please confirm that this email address is yours.',
        'action' => 'Verify email address',
        'expires' => 'This link is valid for :minutes minutes.',
        'ignore' => 'If you do not recognise this email, you do not need to do anything.',
    ],

    'break_glass' => [
        'subject' => 'Break-glass access to the data of :company',
        'requested' => 'A platform administrator asks for temporary access to read the data of :company. Read the reason, then approve or reject it.',
        'emergency' => 'A platform administrator started read access to the data of :company because of a security incident. It lasts at most 30 minutes. You can revoke it at once.',
        'started' => 'The approved read access to the data of :company has started.',
        'approved' => 'Your request for access to the data of :company has been approved. Start it within 24 hours.',
        'rejected' => 'Your request for access to the data of :company has been rejected.',
        'ended' => 'The read access to the data of :company has ended.',
        'revoked' => 'The read access to the data of :company has been revoked.',
        'expired' => 'The read access to the data of :company has expired.',
        'action' => 'View details',
    ],

    'invitation' => [
        'subject' => 'Invitation to :company',
        'greeting' => 'Hello,',
        'intro' => 'You are invited to join :company on :app.',
        'action' => 'Open invitation',
        'expires' => 'This link is valid until :date and works once.',
        'ignore' => 'If you do not recognise this invitation, ignore this email.',
    ],

    'administrator_locked' => [
        'subject' => 'Important: :company has no active administrator',
        'greeting' => 'Hello,',
        'intro' => 'For security reasons, the account of the last active administrator of :company on :app has been locked.',
        'effect' => 'Members can keep working, but nobody can manage members, invitations or departments for now. No data has been deleted.',
        'next' => 'Please decide who should replace this administrator and tell your contact at the platform. They will send that person an invitation.',
    ],

    'new_email' => [
        'subject' => 'Confirm your new email address',
        'intro' => 'Confirm that this address will be used for your account. Open the link in the browser where you are signed in.',
        'action' => 'Confirm new address',
        'expires' => 'This link is valid for :minutes minutes.',
        'ignore' => 'If you did not ask for this, ignore this email.',
    ],

    'account_notice' => [
        'email_changed' => [
            'subject' => 'Your account email address was changed',
            'intro' => 'Your account now uses another email address.',
        ],
        'password_changed' => [
            'subject' => 'Your password was changed',
            'intro' => 'The password of your account was just changed and all other devices were signed out.',
        ],
        'unexpected' => 'If this was not you, contact your administrator at once.',
    ],

];
