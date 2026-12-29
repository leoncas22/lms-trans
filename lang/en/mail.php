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

];
