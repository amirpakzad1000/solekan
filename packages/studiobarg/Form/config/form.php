<?php

declare(strict_types=1);

return [
    'locales' => [config('app.locale', 'en')],
    // Main table columns belong to the base locale; other languages use translations.
    'base_locale' => config('app.locale', 'en'),
    'admin_routes_enabled' => false,
    'public_routes_enabled' => false,
    'legacy_routes_enabled' => false,
    'admin_prefix' => 'admin/forms',
    'assets_path' => 'vendor/form',
    'host_layouts' => false,

    'admin_middleware' => ['web', 'auth'],

    'admin_layout' => env('FORM_ADMIN_LAYOUT', null),

    'front_layout' => env('FORM_FRONT_LAYOUT', null),

    'permissions' => [
        'manage' => ['manage forms', 'manage-forms'],
    ],

    'rate_limits' => [
        'submit' => [
            'max_attempts' => (int) env('FORM_RATE_LIMIT_MAX_ATTEMPTS', 5),
            'decay_minutes' => (int) env('FORM_RATE_LIMIT_DECAY_MINUTES', 60),
        ],
    ],

    'honeypot' => [
        'enabled' => (bool) env('FORM_HONEYPOT_ENABLED', true),
        'field' => env('FORM_HONEYPOT_FIELD', 'website_url'),
    ],

    'captcha' => [
        'enabled' => (bool) env('FORM_CAPTCHA_ENABLED', false),
        'driver' => env('FORM_CAPTCHA_DRIVER', 'null'),
        'field' => env('FORM_CAPTCHA_FIELD', 'cf-turnstile-response'),
        'site_key' => env('FORM_CAPTCHA_SITE_KEY'),
        'secret' => env('FORM_CAPTCHA_SECRET'),
        'verify_url' => env('FORM_CAPTCHA_VERIFY_URL'),
    ],

    'notifications' => [
        'enabled' => (bool) env('FORM_NOTIFICATIONS_ENABLED', true),
        'admin_email' => env('FORM_ADMIN_EMAIL'),
        'auto_reply' => (bool) env('FORM_AUTO_REPLY_ENABLED', false),
    ],

    'uploads' => [
        'disk' => env('FORM_UPLOAD_DISK', 'local'),
        'path' => env('FORM_UPLOAD_PATH', 'form-uploads'),
        'max_size_kb' => (int) env('FORM_UPLOAD_MAX_KB', 10240),
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'txt'],
    ],

    'allowed_field_types' => [
        'text',
        'email',
        'textarea',
        'select',
        'radio',
        'checkbox',
        'file',
        'image',
        'number',
        'tel',
        'mobile',
        'url',
        'date',
        'time',
        'datetime-local',
        'hidden',
    ],

    'max_fields_per_form' => (int) env('FORM_MAX_FIELDS_PER_FORM', 50),

    'max_payload_kb' => (int) env('FORM_MAX_PAYLOAD_KB', 512),

    'cache' => [
        'enabled' => (bool) env('FORM_CACHE_ENABLED', true),
        'ttl' => (int) env('FORM_CACHE_TTL', 86400),
        'prefix' => env('FORM_CACHE_PREFIX', 'forms'),
    ],

    // Legacy compatibility keys
    'admin_email' => env('FORM_ADMIN_EMAIL'),

    'default_settings' => [
        'send_notification' => true,
        'auto_reply' => false,
        'redirect_after_submit' => null,
        'success_message' => 'Thank you! Your form has been submitted successfully.',
        'error_message' => 'There was an error submitting your form. Please try again.',
    ],

    'file_upload' => [
        'max_size' => (int) env('FORM_UPLOAD_MAX_KB', 10240),
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'txt'],
        'storage_disk' => env('FORM_UPLOAD_DISK', 'local'),
        'storage_path' => env('FORM_UPLOAD_PATH', 'form-uploads'),
    ],

    'validation' => [
        'max_file_size' => 'max:10240',
        'allowed_file_types' => 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,txt',
    ],

    'spam_protection' => [
        'enabled' => (bool) env('FORM_HONEYPOT_ENABLED', true),
        'honeypot_field' => env('FORM_HONEYPOT_FIELD', 'website_url'),
        'rate_limiting' => [
            'enabled' => true,
            'max_attempts' => (int) env('FORM_RATE_LIMIT_MAX_ATTEMPTS', 5),
            'decay_minutes' => (int) env('FORM_RATE_LIMIT_DECAY_MINUTES', 60),
        ],
    ],

    'field_types' => [
        'text' => 'Text Input',
        'email' => 'Email Input',
        'textarea' => 'Textarea',
        'select' => 'Select Dropdown',
        'radio' => 'Radio Buttons',
        'checkbox' => 'Checkbox',
        'file' => 'File Upload',
        'image' => 'Image Upload',
        'number' => 'Number Input',
        'tel' => 'Telephone Input',
        'mobile' => 'Mobile Number (Iran)',
        'url' => 'URL Input',
        'date' => 'Date Input',
        'time' => 'Time Input',
        'datetime-local' => 'Date & Time Input',
        'hidden' => 'Hidden Input',
    ],

    'pagination' => [
        'per_page' => 15,
    ],
];
