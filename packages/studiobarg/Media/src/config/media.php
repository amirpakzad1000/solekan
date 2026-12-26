<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Storage Disk & Asynchronous Processing
    |--------------------------------------------------------------------------
    */
    'disk'                    => env('MEDIA_DISK', 'public'),
    'temp_disk'               => env('MEDIA_TEMP_DISK', 'local'),
    'processing_queue'        => env('MEDIA_PROCESSING_QUEUE', 'default'),
    'dispatch_after_response' => env('MEDIA_DISPATCH_AFTER_RESPONSE', null),

    /*
    |--------------------------------------------------------------------------
    | Upload Validation & AppSec Controls
    |--------------------------------------------------------------------------
    */
    'allow_svg'        => (bool) env('MEDIA_ALLOW_SVG', false),
    'max_file_size_kb' => (int) env('MEDIA_MAX_FILE_SIZE_KB', 20480), // 20 MB

    'max_file_sizes' => [
        'image'    => 10 * 1024 * 1024,  // 10 MB
        'video'    => 100 * 1024 * 1024, // 100 MB
        'audio'    => 20 * 1024 * 1024,  // 20 MB
        'document' => 15 * 1024 * 1024,  // 15 MB
    ],

    'allowed_mimes' => [
        'jpeg', 'jpg', 'jfif', 'png', 'gif', 'webp', 'avif',
        'mp4', 'avi', 'mov', 'wmv', 'flv', 'webm',
        'mp3', 'wav', 'ogg', 'aac',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt',
    ],

    'allowed_mimetypes' => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/avif',
        'video/mp4',
        'video/quicktime',
        'video/x-msvideo',
        'video/webm',
        'audio/mpeg',
        'audio/wav',
        'audio/ogg',
        'audio/aac',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ],

    /*
    |--------------------------------------------------------------------------
    | Conversions & Image Optimization
    |--------------------------------------------------------------------------
    */
    'generate_next_gen' => env('MEDIA_GENERATE_NEXT_GEN', true),
    'strip_exif'        => env('MEDIA_STRIP_EXIF', true),
    'webp_quality'      => (int) env('MEDIA_WEBP_QUALITY', 82),
    'avif_quality'      => (int) env('MEDIA_AVIF_QUALITY', 75),

    'conversions' => [
        'auto_convert_webp' => env('MEDIA_AUTO_CONVERT_WEBP', true),
        'default_quality'   => (int) env('MEDIA_WEBP_QUALITY', 82),
        'strip_exif'        => env('MEDIA_STRIP_EXIF', true),
        'variants'          => [
            'original_webp' => [
                'quality'   => (int) env('MEDIA_WEBP_ORIGINAL_QUALITY', 85),
                'max_width' => (int) env('MEDIA_WEBP_MAX_WIDTH', 2560),
            ],
            'public' => [
                'width'   => 1200,
                'height'  => 1200,
                'quality' => 82,
                'sharpen' => 10,
            ],
            'preview' => [
                'width'   => 600,
                'height'  => 600,
                'quality' => 80,
                'sharpen' => 10,
            ],
            'list' => [
                'width'   => 370,
                'height'  => 320,
                'quality' => 80,
                'sharpen' => 10,
            ],
            'thumb' => [
                'width'   => 150,
                'height'  => 150,
                'quality' => 75,
                'sharpen' => 10,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Watermark, CDN & Fallback Placeholder
    |--------------------------------------------------------------------------
    */
    'cdn_url'            => env('MEDIA_CDN_URL', null),
    'watermark_path'     => env('MEDIA_WATERMARK_PATH', storage_path('app/watermark.png')),
    'watermark_opacity'  => (int) env('MEDIA_WATERMARK_OPACITY', 50),
    'watermark_position' => env('MEDIA_WATERMARK_POSITION', 'bottom-right'),
    'watermark_padding'  => (int) env('MEDIA_WATERMARK_PADDING', 24),
    'placeholder_url'    => env('MEDIA_PLACEHOLDER_URL', 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'),

    /*
    |--------------------------------------------------------------------------
    | Admin Panel, Authorization & Rate Limiting
    |--------------------------------------------------------------------------
    */
    'admin_routes_enabled' => false,
    'api_routes_enabled'   => false,
    'admin_middleware' => ['web', 'auth'],
    'api_middleware'   => ['web', 'auth'],
    'admin_layout'     => env('MEDIA_ADMIN_LAYOUT', 'Media::layouts.admin'),
    'dashboard_route'  => null,
    'admin_roles'      => ['super admin', 'super-admin', 'admin', 'content admin'],
    'browse_roles'     => ['super admin', 'super-admin', 'admin', 'content admin', 'editor', 'author'],
    'delete_roles'     => ['super admin', 'super-admin', 'admin', 'content admin'],

    'permissions' => [
        'manage' => 'manage media',
    ],

    'rate_limits' => [
        'upload' => [
            'max_attempts'  => (int) env('MEDIA_UPLOAD_MAX_ATTEMPTS', 30),
            'decay_seconds' => (int) env('MEDIA_UPLOAD_DECAY_SECONDS', 60),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Gallery & Polymorphic Host Extensions (OCP)
    |--------------------------------------------------------------------------
    */
    'bulk_delete_mode'    => env('MEDIA_BULK_DELETE_MODE', 'hard'),
    'allow_detach_toggle' => env('MEDIA_ALLOW_DETACH_TOGGLE', true),
    'gallery_per_page'    => (int) env('MEDIA_GALLERY_PER_PAGE', 24),
    'gallery_max_per_page' => 100,
    'attachable_models'   => [],
    'used_by_routes'      => [],
    'legacy_path_map'     => [],
];
