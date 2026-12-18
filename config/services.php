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

    'github' => [
        // Read-only repository inspection untuk Product Management & Audit.
        // Token opsional (private repo / rate limit); JANGAN pernah hardcode di source.
        'token' => env('GITHUB_TOKEN', ''),
        'api_url' => env('GITHUB_API_URL', 'https://api.github.com'),
        'timeout' => (int) env('GITHUB_TIMEOUT', 20),
    ],

    'marketplace' => [
        // Token shared-secret untuk webhook marketplace (header X-Webhook-Token).
        // Kosong = tidak ditegakkan (kompatibel integrasi lama).
        'webhook_token' => env('MARKETPLACE_WEBHOOK_TOKEN', ''),
    ],

];
