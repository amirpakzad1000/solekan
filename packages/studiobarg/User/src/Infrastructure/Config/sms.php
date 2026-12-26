<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | SMS Service Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for SMS service providers
    | Supported providers: 'raygansms', 'trez'
    |
    */

    'enabled' => env('SMS_ENABLED', env('RAYGANSMS_ENABLED', false)),

    'provider' => env('SMS_PROVIDER', 'raygansms'),

    'raygansms' => [
        'api_key' => env('RAYGANSMS_API_KEY'),
        'sender' => env('RAYGANSMS_SENDER'),
        'base_url' => env('RAYGANSMS_BASE_URL', 'https://api.raygansms.com/'),
        'timeout' => env('RAYGANSMS_TIMEOUT', 30),
    ],

    'trez' => [
        'username' => env('TREZ_SMS_USERNAME'),
        'password' => env('TREZ_SMS_PASSWORD'),
        'phone_number' => env('TREZ_SMS_PHONE_NUMBER'),
        'base_url' => env('TREZ_SMS_BASE_URL', 'http://smspanel.trez.ir/api/smsAPI'),
        'timeout' => env('TREZ_SMS_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback Configuration
    |--------------------------------------------------------------------------
    |
    | When SMS sending fails, fallback to logging
    |
    */
    'fallback_to_log' => env('SMS_FALLBACK_TO_LOG', true),

    /*
    |--------------------------------------------------------------------------
    | Message Templates
    |--------------------------------------------------------------------------
    |
    | Default message templates for different OTP types
    |
    */
    'templates' => [
        'login' => 'کد ورود شما: {otp}',
        'register' => 'کد تایید ثبت نام: {otp}',
        'reset_password' => 'کد تایید تغییر رمز عبور: {otp}',
    ],
];

