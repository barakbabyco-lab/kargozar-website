<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Zohal API connection
    |--------------------------------------------------------------------------
    | Credentials are read only from the server environment. Never commit
    | tokens or service activation codes to the repository.
    */
    'base_url' => rtrim(env('ZOHAL_BASE_URL', 'https://service.zohal.io'), '/'),
    // Zohal uses Authorization: Bearer <token>.
    'api_token' => env('ZOHAL_API_TOKEN', ''),
    'server_ip' => env('ZOHAL_SERVER_IP', ''),
    'gateways' => [
        'postal_code' => [
            'title' => 'احراز کدپستی',
            'activation_code' => env('ZOHAL_GATEWAY_POSTAL_CODE', ''),
        ],
        'mobile' => [
            'title' => 'احراز شماره موبایل',
            'activation_code' => env('ZOHAL_GATEWAY_MOBILE', ''),
        ],
        'bank_card' => [
            'title' => 'استعلام کارت بانکی',
            'activation_code' => env('ZOHAL_GATEWAY_BANK_CARD', ''),
        ],
        'identity' => [
            'title' => 'احراز اطلاعات هویتی',
            'activation_code' => env('ZOHAL_GATEWAY_IDENTITY', ''),
        ],
        'company' => [
            'title' => 'استعلام شرکت',
            'activation_code' => env('ZOHAL_GATEWAY_COMPANY', ''),
        ],
        'video_identity' => [
            'title' => 'احراز هویت ویدیویی',
            'activation_code' => env('ZOHAL_GATEWAY_VIDEO_IDENTITY', ''),
        ],
        'bank_credit' => [
            'title' => 'استعلام اعتبارسنجی بانکی',
            'activation_code' => env('ZOHAL_GATEWAY_BANK_CREDIT', ''),
        ],
        'national_id_bank_card' => [
            'title' => 'تطابق شماره ملی و کارت بانکی',
            'activation_code' => env('ZOHAL_GATEWAY_NATIONAL_ID_BANK_CARD', ''),
        ],
    ],
];
