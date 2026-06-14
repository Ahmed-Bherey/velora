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

    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Webhook Secrets
    |--------------------------------------------------------------------------
    | Used by WebhookVerificationService to validate inbound webhook signatures.
    | Set these values in your .env — never commit real secrets to source control.
    */

    'stripe' => [
        'webhook_secret'         => env('STRIPE_WEBHOOK_SECRET'),
        'webhook_tolerance_secs' => (int) env('STRIPE_WEBHOOK_TOLERANCE', 300),
    ],

    'paymob' => [
        'api_key'        => env('PAYMOB_API_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'iframe_id'      => env('PAYMOB_IFRAME_ID'),
        'hmac_secret'    => env('PAYMOB_HMAC_SECRET'),
        'callback_url'   => env('PAYMOB_CALLBACK_URL'),
    ],

    'fawry' => [
        'security_key' => env('FAWRY_SECURITY_KEY'),
    ],

];
