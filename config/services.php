<?php

return [
    'gombyang_provider' => env('GOMBYANG_PROVIDER', 'openai'),
    'groq' => ['key' => env('GROQ_API_KEY')],
    'openai' => ['key' => env('OPENAI_API_KEY')],
    'fonnte' => [
        'enabled' => env('FONNTE_DEMO_ENABLED', false),
        'production_enabled' => env('FONNTE_PRODUCTION_ENABLED', false),
        'token' => env('FONNTE_TOKEN'),
        'demo_recipient' => env('FONNTE_DEMO_RECIPIENT'),
        'demo_testers_enabled' => env('FONNTE_DEMO_TESTERS_ENABLED', false),
        'local_self_service' => env('FONNTE_LOCAL_SELF_SERVICE', false),
    ],
    'google' => ['client_id' => env('GOOGLE_CLIENT_ID')],
    'turnstile' => [
        'mobile_enabled' => env('TURNSTILE_MOBILE_ENABLED', false),
        'admin_enabled' => env('TURNSTILE_ADMIN_ENABLED', false),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY'),
        'mobile_hostname' => env('TURNSTILE_MOBILE_HOSTNAME'),
        'admin_hostname' => env('TURNSTILE_ADMIN_HOSTNAME'),
    ],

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

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
    ],

];
