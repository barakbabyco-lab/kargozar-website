<?php

return [

    /*
    |----------------------------------------------------------------------
    | Third Party Services
    |----------------------------------------------------------------------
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

    'otp' => [
        'provider' => env('OTP_PROVIDER', 'auto'),
    ],

    'farazsms' => [
        'api_key' => env('FARAZSMS_API_KEY'),
        'pattern_code' => env('FARAZSMS_OTP_PATTERN_CODE'),
        'line_number' => env('FARAZSMS_LINE_NUMBER'),
    ],

    'accounting_test_otp' => [
        // Disabled unless both values are explicitly set in the production .env file.
        // Never commit the test code to source control.
        'mobile' => env('ACCOUNTING_TEST_OTP_MOBILE', ''),
        'code' => env('ACCOUNTING_TEST_OTP_CODE', ''),
    ],

    'ippanel' => [
        'api_key' => env('IPPANEL_API_KEY'),
        'pattern_code' => env('IPPANEL_OTP_PATTERN_CODE'),
        'from_number' => env('IPPANEL_FROM_NUMBER'),
    ],

];
