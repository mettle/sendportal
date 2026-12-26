<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported Locale
    |--------------------------------------------------------------------------
    |
    | This array holds the list of supported locale for Sendportal.
    |
    */
    'locale' => [
        'supported' => [
            'en' => ['name' => 'English', 'native' => 'English'],
            'nl' => ['name' => 'Dutch', 'native' => 'Nederlands'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Auth Settings
    |--------------------------------------------------------------------------
    |
    | Configure the Sendportal authentication functionality.
    |
    */
    'auth' => [
        // Open public signup (anyone can create an account + new workspace).
        'register' => env('SENDPORTAL_REGISTER', false),
        // Workspace owners can invite members. Invitees still use /register?invitation=…
        // but the public “Register” link stays hidden unless register is also true.
        'invite' => env('SENDPORTAL_INVITE', true),
        'password_reset' => env('SENDPORTAL_PASSWORD_RESET', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | API Throttle Settings
    |--------------------------------------------------------------------------
    |
    | Configure the Sendportal API throttling.
    | For more information see https://laravel.com/docs/master/routing#rate-limiting
    |
    */
    'throttle_middleware' => 'throttle:'.env('SENDPORTAL_THROTTLE_MIDDLEWARE', '60,1'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Cron Secret
    |--------------------------------------------------------------------------
    |
    | Token for GET /cron/{token} (and GET /cron?token=). Empty disables the
    | endpoint. Used when the host has no crontab; an external pinger hits
    | the URL every minute.
    |
    */
    'cron_secret' => env('CRON_SECRET', ''),
];
