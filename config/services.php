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

    'dikho_backend' => [
        'url' => env('DIKHO_BACKEND_URL'),
        'token' => env('DIKHO_BACKEND_TOKEN'),
        'webhook_secret' => env('DIKHO_BACKEND_WEBHOOK_SECRET'),
        'timeout' => (int) env('DIKHO_BACKEND_TIMEOUT', 15),
        'design_variants' => max(1, min(3, (int) env('DIKHO_DESIGN_VARIANTS', 3))),
        // AI design requests (new designs, AI changes, other looks) one post may make; the owner's own edits are free.
        'ai_requests_per_post' => max(1, (int) env('DIKHO_AI_REQUESTS_PER_POST', 12)),
        'ai_requests_per_post_free' => max(1, (int) env('DIKHO_AI_REQUESTS_PER_POST_FREE', 3)),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
