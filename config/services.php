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

    'google' => [
        'sheets' => [
            'credentials' => storage_path('app/google/credentials.json'),
            'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID'),
        ],
        'gmail' => [
            'oauth_client' => storage_path('app/google/gmail-oauth-client.json'),
            'redirect_uri' => env('GOOGLE_GMAIL_REDIRECT_URI', 'http://127.0.0.1:8002/google/oauth/callback'),
            'sender_email' => env('GOOGLE_GMAIL_SENDER', 'primefitnessstudio2@gmail.com'),
        ],
    ],

    'workout_api' => [
        'url' => env('WORKOUT_API_URL', 'http://127.0.0.1:8001'),
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
    ],

    // ai-service (Prima dan menu Chat admin). key = ADMIN_API_KEY di .env ai-service.
    'ai' => [
        'url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8000'),
        'key' => env('AI_SERVICE_KEY'),
    ],

];
