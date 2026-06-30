<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),

        'secret' => env(
            'AWS_SECRET_ACCESS_KEY'
        ),

        'region' => env(
            'AWS_DEFAULT_REGION',
            'us-east-1'
        ),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env(
                'SLACK_BOT_USER_OAUTH_TOKEN'
            ),

            'channel' => env(
                'SLACK_BOT_USER_DEFAULT_CHANNEL'
            ),
        ],
    ],

    'gemini' => [
        'api_key' => env(
            'GEMINI_API_KEY'
        ),

        'model' => env(
            'GEMINI_MODEL',
            'gemini-3.1-flash-lite'
        ),

        'fallback_model' => env(
            'GEMINI_FALLBACK_MODEL',
            'gemini-3.5-flash'
        ),

        'base_url' => env(
            'GEMINI_BASE_URL',
            'https://generativelanguage.googleapis.com/v1beta'
        ),

        'cache_hours' => (int) env(
            'GEMINI_CACHE_HOURS',
            12
        ),
    ],

];
