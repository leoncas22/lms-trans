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
    ],

];
