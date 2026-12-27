<?php

declare(strict_types=1);

return [
    // A package must not silently claim URLs in another project.
    'routes' => [
        'admin' => false,
        'api' => false,
        'tracking' => false,
        'webhooks' => false,
    ],
    'admin_prefix' => 'admin',
    'admin_middleware' => ['can:manage notifications'],
    'api_middleware' => ['web', 'auth'],
    'admin_layout' => env('NOTIFICATION_ADMIN_LAYOUT', 'notification::admin.layouts.app'),
    'recipient_provider' => null, // defaults to the current auth guard's provider
    'integrations' => ['eventing' => false],
    'cache' => [
        'enabled' => true,
        'template_ttl' => 3600,
    ],
    'webhook_tokens' => [
        'mailgun' => env('NOTIFICATION_MAILGUN_WEBHOOK_TOKEN'),
        'kavenegar' => env('NOTIFICATION_KAVENEGAR_WEBHOOK_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default channels for SendNotificationCommand when omitted by caller
    |--------------------------------------------------------------------------
    */
    'default_channels' => ['database'],

    /*
    |--------------------------------------------------------------------------
    | Queue connection / name for SendNotificationJob
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'connection' => env('NOTIFICATION_QUEUE_CONNECTION', null),
        'name' => env('NOTIFICATION_QUEUE', 'notifications'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS Service Configuration (Secret Safety)
    |--------------------------------------------------------------------------
    | All SMS credentials loaded via env() with zero hardcoded secrets.
    | Fallbacks are wired to config('sms.*') for seamless backwards compatibility.
    */
    'sms' => [
        'enabled' => (bool) env('SMS_ENABLED', env('RAYGANSMS_ENABLED', false)),
        'provider' => env('SMS_PROVIDER', 'raygansms'),
        'fallback_to_log' => (bool) env('SMS_FALLBACK_TO_LOG', true),
        'simulate' => (bool) env('NOTIFICATION_SMS_SIMULATE', false),

        'raygansms' => [
            'api_key' => env('RAYGANSMS_API_KEY', ''),
            'sender' => env('RAYGANSMS_SENDER', ''),
            'base_url' => env('RAYGANSMS_BASE_URL', 'https://api.raygansms.com/'),
            'timeout' => (int) env('RAYGANSMS_TIMEOUT', 30),
        ],

        'trez' => [
            'username' => env('TREZ_SMS_USERNAME', ''),
            'password' => env('TREZ_SMS_PASSWORD', ''),
            'phone_number' => env('TREZ_SMS_PHONE_NUMBER', ''),
            'base_url' => env('TREZ_SMS_BASE_URL', 'https://smspanel.trez.ir/api/smsAPI'),
            'timeout' => (int) env('TREZ_SMS_TIMEOUT', 30),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Channel Drivers (OCP Extensibility)
    |--------------------------------------------------------------------------
    | Register additional notification channel strategy classes that implement
    | Studiobarg\Notification\Domain\Contracts\NotificationChannelInterface.
    */
    'custom_channels' => [
        // 'telegram' => \App\NotificationChannels\TelegramChannel::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Marketing automation tracking (click + open)
    |--------------------------------------------------------------------------
    */
    'tracking' => [
        'enabled' => false,
        'base_url' => env('NOTIFICATION_TRACKING_BASE_URL', env('APP_URL', 'http://localhost')),
        'link_path' => '/t',
        'pixel_path' => '/p',
        'code_length' => (int) env('NOTIFICATION_TRACKING_CODE_LENGTH', 32),
        'rate_limit' => [
            'max_attempts' => (int) env('NOTIFICATION_TRACKING_MAX_BURST_ATTEMPTS', 5),
            'decay_seconds' => (int) env('NOTIFICATION_TRACKING_BURST_DECAY_SECONDS', 2),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery Webhook Providers
    |--------------------------------------------------------------------------
    */
    'webhook_providers' => [
        // 'sendgrid' => \Studiobarg\Notification\Infrastructure\Webhooks\SendGridWebhookStrategy::class,
    ],
];
