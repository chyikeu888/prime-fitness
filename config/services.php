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

    'google_sheets' => [
        'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID', '14_VbALl-1d8Bel3KdElZP_-ZMGM6WEC9F8bmWqtoPSk'),
        'gid' => env('GOOGLE_SHEETS_GID', '1719927540'),
        'sheet_name' => env('GOOGLE_SHEETS_SHEET_NAME', 'DAFTAR'),
        'header_row' => (int) env('GOOGLE_SHEETS_HEADER_ROW', 3),
        'driver' => env('GOOGLE_SHEETS_DRIVER', 'apps_script'),
        'webhook_url' => env('GOOGLE_SHEETS_WEBHOOK_URL'),
        'webhook_secret' => env('GOOGLE_SHEETS_WEBHOOK_SECRET'),
        'credentials_path' => env('GOOGLE_SHEETS_CREDENTIALS_PATH', storage_path('app/google-service-account.json')),
        'auto_push' => filter_var(env('GOOGLE_SHEETS_AUTO_PUSH', true), FILTER_VALIDATE_BOOLEAN),
        'auto_pull' => filter_var(env('GOOGLE_SHEETS_AUTO_PULL', false), FILTER_VALIDATE_BOOLEAN),
    ],

];
