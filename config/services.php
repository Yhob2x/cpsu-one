<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Google Workspace OAuth client for CPSU ONE sign-in (Google Cloud console > APIs & Services > Credentials).
    'google' => [
        'client_id' => env('CPSU_SSO_CLIENT_ID'),
        'client_secret' => env('CPSU_SSO_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback',
    ],

    // CPSU HRIS v1 API: may this email sign in? (docs/cpsu-hris-data.md)
    'hris' => [
        'url' => env('HRIS_API_URL'),
        'token' => env('HRIS_V1_API_TOKEN'),
    ],

];
