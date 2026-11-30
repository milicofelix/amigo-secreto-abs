<?php

return [

    'web_push' => [
        'subject' => env('WEB_PUSH_SUBJECT'),
        'public_key' => env('WEB_PUSH_PUBLIC_KEY'),
        'private_key' => env('WEB_PUSH_PRIVATE_KEY'),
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

    'whatsapp' => [
        'auth_enabled' => env('WHATSAPP_AUTH_ENABLED', false),
        'token' => env('WHATSAPP_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
        'waba_id' => env('WHATSAPP_WABA_ID'),
        'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v20.0'),
        'template_name' => env('WHATSAPP_TEMPLATE_NAME', 'as2025'),
        'auth_api_url' => env('WHATSAPP_AUTH_API_URL', 'https://graph.facebook.com/v27.0'),
        'auth_template' => env('WHATSAPP_AUTH_TEMPLATE'),
        'auth_language' => env('WHATSAPP_AUTH_LANGUAGE', 'pt_BR'),
    ],
];
