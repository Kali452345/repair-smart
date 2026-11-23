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

    'sms_delivery_enabled' => (bool) env('SMS_DELIVERY_ENABLED', true),

    'sms_provider' => env('SMS_PROVIDER', 'bms'),

    'bms' => [
        'sms' => [
            'base_url' => env('BMS_SMS_BASE_URL', 'https://api.mnotify.com'),
            'api_key' => env('BMS_SMS_API_KEY'),
            'sender_id' => env('BMS_SMS_SENDER_ID'),
            'timeout' => (int) env('BMS_SMS_TIMEOUT', 10),
            'connect_timeout' => (int) env('BMS_SMS_CONNECT_TIMEOUT', 5),
        ],
    ],

    'hubtel' => [
        'sms' => [
            'base_url' => env('HUBTEL_SMS_BASE_URL', 'https://sms.hubtel.com'),
            'client_id' => env('HUBTEL_SMS_CLIENT_ID'),
            'client_secret' => env('HUBTEL_SMS_CLIENT_SECRET'),
            'sender_id' => env('HUBTEL_SMS_SENDER_ID'),
            'timeout' => (int) env('HUBTEL_SMS_TIMEOUT', 10),
            'connect_timeout' => (int) env('HUBTEL_SMS_CONNECT_TIMEOUT', 5),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
