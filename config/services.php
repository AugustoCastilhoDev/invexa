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

    'asaas' => [
        'webhook_token' => env('ASAAS_WEBHOOK_TOKEN', ''),
    ],

    // Cora — cobrança das assinaturas do Invexa (boleto + Pix), Integração Direta (mTLS)
    'cora' => [
        'environment'   => env('CORA_ENVIRONMENT', 'stage'), // stage | production
        'client_id'     => env('CORA_CLIENT_ID'),
        'certificate'   => env('CORA_CERTIFICATE_PATH', storage_path('app/cora/certificate.pem')),
        'private_key'   => env('CORA_PRIVATE_KEY_PATH', storage_path('app/cora/private-key.key')),
        'webhook_token' => env('CORA_WEBHOOK_TOKEN'),
        'base_urls'     => [
            'stage'      => 'https://matls-clients.api.stage.cora.com.br',
            'production' => 'https://matls-clients.api.cora.com.br',
        ],
    ],
];