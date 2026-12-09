<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        'android_client_id' => env('GOOGLE_ANDROID_CLIENT_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | HRIS Payslip Integration
    |--------------------------------------------------------------------------
    |
    | Configuration for the external HRIS system payslip API.
    | The base_url should NOT include a trailing slash.
    | Example: https://demohris.binanexa.com
    |
    */
    'hris' => [
        'base_url' => env('HRIS_BASE_URL', ''),
        'api_key' => env('HRIS_API_KEY', ''),
        'timeout' => env('HRIS_API_TIMEOUT', 30),
    ],

];
