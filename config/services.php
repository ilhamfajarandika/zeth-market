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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'duitku' => [
        'merchant_code' => env('DUITKU_MERCHANT_CODE'),
        'api_key' => env('DUITKU_API_KEY'),
        'sandbox' => env('DUITKU_SANDBOX', true),
    ],

    'melo' => [
        'base_url' => env('MELO_BASE_URL', 'https://api.melostore.id/api/v1/h2h'),
        'api_key' => env('MELO_API_KEY'),
        'secret_key' => env('MELO_SECRET_KEY'),
        'webhook_secret' => env('MELO_WEBHOOK_SECRET'),
        'sandbox' => env('MELO_SANDBOX', true),
        // Cek nickname memakai billing akun H2H (tidak ada sandbox per request). Terpisah dari MELO_SANDBOX agar top up tetap sandbox.
        'nickname_live' => (bool) env('MELO_NICKNAME_LIVE', false),
        // Peringatan saldo H2H (Rupiah). Di bawah/sama dengan nilai ini = rendah; di bawah/sama setengahnya = kritis.
        'low_balance_threshold' => (int) env('MELO_LOW_BALANCE_THRESHOLD', 500000),
    ],

    // Login pelanggan dengan Google (Socialite). Redirect relatif diubah ke URL absolut dari APP_URL.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'whatsapp' => [
        'admin_number' => env('ADMIN_WHATSAPP'),
    ],

];
