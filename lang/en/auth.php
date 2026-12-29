<?php

return [

    'failed' => 'The email address or password is incorrect.',
    'password' => 'The password is incorrect.',
    'throttle' => 'Too many attempts. Try again in :seconds seconds.',

    'panel' => [
        'title' => 'Clear training, for every company.',
        'text' => 'One account for all the companies you work in. The data of each company stays separate.',
    ],

    'fields' => [
        'email' => 'Email address',
        'password' => 'Password',
        'new_password' => 'New password',
        'password_confirmation' => 'Repeat the new password',
        'repeat_password' => 'Repeat password',
        'password_hint' => 'At least 12 characters. A few words you remember easily are safer than one complicated word.',
        'code' => '6-digit code',
        'recovery_code' => 'Recovery code',
        'show_password' => 'Show password',
        'hide_password' => 'Hide password',
    ],

    'login' => [
        'title' => 'Sign in',
        'intro' => 'Use the account you received from your company administrator.',
        'submit' => 'Sign in',
        'forgot' => 'Forgot your password?',
        'no_account' => 'No account yet? Contact your company administrator.',
    ],

    'forgot' => [
        'title' => 'Forgot your password',
        'intro' => 'Enter your email address. We will send a link to create a new password.',
        'submit' => 'Send link',
        'back' => 'Back to sign in',
    ],

    'reset' => [
        'not_the_old_one' => 'Choose a password you have not used for this account before.',
        'title' => 'Create a new password',
        'intro' => 'After the change, you will be signed out on all devices.',
        'submit' => 'Save password',
        'request_new' => 'Request a new link',
    ],

    'verify' => [
        'title' => 'Check your email',
        'intro' => 'Open the link we sent to :email to confirm that this address is yours.',
        'help' => 'No email yet? Check your spam folder or request a new link.',
        'submit' => 'Send the link again',
        'sent' => 'A new link has been sent. It is valid for 60 minutes.',
    ],

    'confirm' => [
        'title' => 'Confirm your password',
        'intro' => 'Enter your password again before opening the security settings.',
        'submit' => 'Confirm',
    ],

    'challenge' => [
        'title' => 'Two-factor verification',
        'intro' => 'Open your authenticator app and enter the code it shows.',
        'submit' => 'Verify',
        'use_recovery' => 'Use a recovery code',
        'invalid' => 'The code is wrong or no longer valid. Wait for the next code and try again.',
        'back' => 'Back to sign in',
    ],

    'recovery' => [
        'title' => 'Sign in with a recovery code',
        'intro' => 'Enter one of the recovery codes you saved. Each code works only once.',
        'submit' => 'Sign in',
        'use_code' => 'Use a code from the app',
        'invalid' => 'The recovery code is wrong or has already been used.',
    ],

    'expired' => [
        'title' => 'Your session has ended',
        'intro' => 'For your security, you were signed out after a period without activity. Sign in again to continue.',
        'submit' => 'Sign in again',
    ],

    'logout' => 'Sign out',

];
