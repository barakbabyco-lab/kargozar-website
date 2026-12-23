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
    'server_ip' => env('ZOHAL_SERVER_IP', ''),
    'gateways' => [
        'postal_code' => [
            'title' => 'احراز کدپستی',
            'token' => env('ZOHAL_GATEWAY_POSTAL_CODE', ''),
        ],
        'mobile' => [
            'title' => 'احراز شماره موبایل',
            'token' => env('ZOHAL_GATEWAY_MOBILE', ''),
        ],
        'bank_card' => [
            'title' => 'استعلام کارت بانکی',
            'token' => env('ZOHAL_GATEWAY_BANK_CARD', ''),
        ],
        'identity' => [
            'title' => 'احراز اطلاعات هویتی',
            'token' => env('ZOHAL_GATEWAY_IDENTITY', ''),
        ],
        'company' => [
            'title' => 'استعلام شرکت',
            'token' => env('ZOHAL_GATEWAY_COMPANY', ''),
        ],
        'video_identity' => [
            'title' => 'احراز هویت ویدیویی',
            'token' => env('ZOHAL_GATEWAY_VIDEO_IDENTITY', ''),
        ],
        'bank_credit' => [
            'title' => 'استعلام اعتبارسنجی بانکی',
            'token' => env('ZOHAL_GATEWAY_BANK_CREDIT', ''),
        ],
        'national_id_bank_card' => [
            'title' => 'تطابق شماره ملی و کارت بانکی',
            'token' => env('ZOHAL_GATEWAY_NATIONAL_ID_BANK_CARD', ''),
        ],
    ],
];
