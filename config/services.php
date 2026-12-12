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

    // Login Google (khusus warga). Redirect URI default: APP_URL/google-callback
    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
        'redirect'      => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/google-callback'),
    ],

    // Hanya server Laravel yang menggunakan kunci ini; tidak dikirim ke browser.
    'supabase' => [
        'storage_enabled' => env('SUPABASE_STORAGE_ENABLED', false),
        'url' => env('SUPABASE_URL', env('NEXT_PUBLIC_SUPABASE_URL', '')),
        'secret_key' => env('SUPABASE_SECRET_KEY', env('SUPABASE_SERVICE_ROLE_KEY', '')),
        'private_bucket' => env('SUPABASE_PRIVATE_BUCKET', 'kelurahan-private'),
        'public_bucket' => env('SUPABASE_PUBLIC_BUCKET', 'kelurahan-public'),
    ],

];
