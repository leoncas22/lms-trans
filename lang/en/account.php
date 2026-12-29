<?php

return [

    'security' => [
        'title' => 'Account security',
        'intro' => 'These settings apply to your account in all companies.',
    ],

    'two_factor' => [
        'title' => 'Two-factor verification',
        'intro' => 'In addition to your password, you need a code from an authenticator app on your phone when you sign in.',
        'enabled' => 'On',
        'disabled' => 'Off',
        'required_notice' => 'Your role requires two-factor verification. Turn it on before you continue.',
        'required' => 'Required for your role and cannot be turned off.',
        'enable' => 'Turn on two-factor verification',
        'replace' => 'Replace device',
        'disable' => 'Turn off',
        'regenerate' => 'Create new recovery codes',
        'manage_intro' => 'Enter a code from your authenticator app or one recovery code, then choose an action.',
        'manage_code' => 'Current code or recovery code',
        'scan' => 'Scan this QR code with your authenticator app.',
        'qr_label' => 'QR code for the authenticator app',
        'manual' => 'Cannot scan it? Enter this key in the app:',
        'confirm_intro' => 'Enter the 6-digit code shown by the app to finish the setup.',
        'confirm' => 'Finish setup',
        'recovery_title' => 'Save your recovery codes now',
        'recovery_intro' => 'These codes are shown only once. Keep them in a safe place. Each code works once if you lose your phone.',
    ],

    'sessions' => [
        'title' => 'Active sessions',
        'intro' => 'Devices that are signed in to your account.',
        'device' => ':browser on :system',
        'unknown' => 'unknown',
        'current' => 'This device',
        'last_active' => 'Active :time',
        'revoke' => 'Sign out all other devices',
        'revoked' => 'All other devices have been signed out.',
        'end_one' => 'Sign out',
        'end_one_label' => 'Sign out :device, :ip',
        'ended' => 'The device has been signed out.',
    ],

    'navigation' => [
        'profile' => 'Profile',
        'security' => 'Security',
    ],

    'profile' => [
        'title' => 'My profile',
        'intro' => 'These details belong to your account and apply in every company.',
        'name_title' => 'Name',
        'name' => 'Full name',
        'updated' => 'Your name has been saved.',
    ],

    'email' => [
        'title' => 'Email address',
        'current' => 'Current address: :email',
        'new' => 'New email address',
        'password' => 'Your password',
        'submit' => 'Send confirmation link',
        'intro' => 'The new address counts once you open the link sent to it. Until then, sign in with the old one.',
        'pending' => 'Waiting for confirmation of :email.',
        'cancel' => 'Cancel change',
        'requested' => 'If :email can be used, a confirmation link is sent to it. The link is valid for 60 minutes.',
        'cancelled' => 'The email change has been cancelled.',
        'changed' => 'Your email address has been changed. Other devices have been signed out.',
        'not_usable' => 'This link cannot be used. Request a new one.',
        'same' => 'This is already your email address.',
    ],

    'password' => [
        'title' => 'Password',
        'intro' => 'After the change, all other devices are signed out.',
        'current' => 'Current password',
        'submit' => 'Change password',
        'changed' => 'Your password has been changed. Other devices have been signed out.',
    ],

];
