<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Temporary Storage Disk for Asynchronous Ingestion
    |--------------------------------------------------------------------------
    | Fast temporary staging area for incoming uploaded files prior to background
    | processing and optimization.
    */
    'temp_disk' => env('MEDIA_TEMP_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Background Processing Queue
    |--------------------------------------------------------------------------
    | The queue connection and tube dedicated to asynchronous media processing.
    */
    'processing_queue' => env('MEDIA_PROCESSING_QUEUE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Dispatch After Response (Zero Worker Requirement for Local/Dev)
    |--------------------------------------------------------------------------
    | When enabled (or null in local/testing environment), media is finalized
    | immediately after the HTTP 202 response is sent, without needing an external
    | queue worker process. Set to false in production with dedicated workers.
    */
    'dispatch_after_response' => env('MEDIA_DISPATCH_AFTER_RESPONSE', null),

    /*
    |--------------------------------------------------------------------------
    | SEO & Next-Gen Formats
    |--------------------------------------------------------------------------
    | Enforce generation of WebP and AVIF formats alongside the original file.
    */
    'generate_next_gen' => env('MEDIA_GENERATE_NEXT_GEN', true),
    'strip_exif'        => env('MEDIA_STRIP_EXIF', true),
    'webp_quality'      => (int) env('MEDIA_WEBP_QUALITY', 82),
    'avif_quality'      => (int) env('MEDIA_AVIF_QUALITY', 75),

    /*
    |--------------------------------------------------------------------------
    | Centralized Automated WebP Conversion Rules
    |--------------------------------------------------------------------------
    | Quality and dimensional standards for automated WebP conversion.
    | Any uploaded raster image (JPEG, PNG, JFIF, BMP) will automatically
    | generate optimized WebP variants according to these rules.
    */
    'conversions' => [
        'auto_convert_webp' => env('MEDIA_AUTO_CONVERT_WEBP', true),
        'default_quality'   => (int) env('MEDIA_WEBP_QUALITY', 82),
        'strip_exif'        => env('MEDIA_STRIP_EXIF', true),
        'variants' => [
            'original_webp' => [
                'quality'   => (int) env('MEDIA_WEBP_ORIGINAL_QUALITY', 85),
                'max_width' => (int) env('MEDIA_WEBP_MAX_WIDTH', 2560),
            ],
            'public' => [
                'width'     => 1200,
                'height'    => 1200,
                'quality'   => 82,
                'sharpen'   => 10,
            ],
            'preview' => [
                'width'     => 600,
                'height'    => 600,
                'quality'   => 80,
                'sharpen'   => 10,
            ],
            'list' => [
                'width'     => 370,
                'height'    => 320,
                'quality'   => 80,
                'sharpen'   => 10,
            ],
            'thumb' => [
                'width'     => 150,
                'height'    => 150,
                'quality'   => 75,
                'sharpen'   => 10,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Content Delivery Network (CDN) Integration
    |--------------------------------------------------------------------------
    | When configured, overrides or rewrites the domain of all public-facing
    | media URLs to route traffic strictly through the CDN (e.g. ArvanCloud/Cloudflare).
    */
    'cdn_url' => env('MEDIA_CDN_URL', null),

    /*
    |--------------------------------------------------------------------------
    | Bulk delete behaviour
    |--------------------------------------------------------------------------
    | 'hard' = remove file from storage and delete DB record.
    | 'detach' = only clear model_type/model_id (keep file and record; media becomes orphan).
    */
    'bulk_delete_mode' => env('MEDIA_BULK_DELETE_MODE', 'hard'),

    /*
    |--------------------------------------------------------------------------
    | Allow detach toggle in admin gallery
    |--------------------------------------------------------------------------
    | When true, the bulk-delete modal shows a checkbox to "detach only" (keep file).
    | When false, bulk delete always uses bulk_delete_mode above.
    */
    'allow_detach_toggle' => env('MEDIA_ALLOW_DETACH_TOGGLE', true),

    /*
    |--------------------------------------------------------------------------
    | Gallery per page
    |--------------------------------------------------------------------------
    */
    'gallery_per_page' => (int) env('MEDIA_GALLERY_PER_PAGE', 24),

    /*
    |--------------------------------------------------------------------------
    | Watermark (for public conversion only; never on original)
    |--------------------------------------------------------------------------
    */
    'watermark_path' => env('MEDIA_WATERMARK_PATH', storage_path('app/watermark.png')),
    'watermark_opacity' => (int) env('MEDIA_WATERMARK_OPACITY', 50),
    'watermark_position' => env('MEDIA_WATERMARK_POSITION', 'bottom-right'),
    'watermark_padding' => (int) env('MEDIA_WATERMARK_PADDING', 24),

    /*
    |--------------------------------------------------------------------------
    | Public URL placeholder when no conversion available
    |--------------------------------------------------------------------------
    */
    'placeholder_url' => env('MEDIA_PLACEHOLDER_URL', '/front/img/all-images/single-img1.png'),

    /*
    |--------------------------------------------------------------------------
    | Admin "Used by" edit routes (model_type => route name with {id} placeholder)
    |--------------------------------------------------------------------------
    */
    'used_by_routes' => [
        // Services (خدمات)
        'Studiobarg\Service\Infrastructure\Models\ServiceModel' => 'admin.services.edit',
        'service' => 'admin.services.edit',
        'Studiobarg\Service\Infrastructure\Models\ServiceSectionModel' => 'admin.services.edit',

        // Portfolios (نمونه کارها)
        'Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel' => 'admin.portfolios.edit',
        'portfolio' => 'admin.portfolios.edit',

        // Articles (مقالات)
        'Studiobarg\Article\Infrastructure\Models\ArticleModel' => 'admin.articles.edit',
        'article' => 'admin.articles.edit',

        // Pages (برگه‌ها)
        'Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage' => 'admin.pages.edit',
        'page' => 'admin.pages.edit',

        // Categories (دسته‌بندی‌ها)
        'Studiobarg\Category\Infrastructure\EloquentCategory' => 'admin.category.edit',
        'category' => 'admin.category.edit',

        // Users (کاربران)
        'Studiobarg\User\Infrastructure\Persistence\Models\UserModel' => 'admin.users.edit',
        'user' => 'admin.users.edit',
    ],
];
