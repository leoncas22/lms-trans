<?php

use Laravel\Fortify\Features;

/*
 * Fortify's own route file is never loaded (see AppServiceProvider). The addresses in use are listed in
 * routes/web/auth.php, so registration, passkeys and the endpoints that return secrets do not exist.
 */
return [

    'guard' => 'web',

    'middleware' => ['web'],

    'auth_middleware' => 'auth',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'views' => true,

    'home' => '/home',

    'prefix' => '',

    'domain' => null,

    'lowercase_usernames' => true,

    // Without a named limiter, Fortify counts failed attempts for each account and IP address itself.
    'limiters' => [
        'login' => null,
        'two-factor' => 'two-factor',
        'passkeys' => null,
    ],

    'redirects' => [
        'logout' => '/login',
        'password-reset' => '/login',
    ],

    'features' => [
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];
