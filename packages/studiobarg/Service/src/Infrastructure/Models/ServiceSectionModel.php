<?php

namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Studiobarg\Media\Infrastructure\Traits\HasStandardMediaConversions;
use Studiobarg\Service\Domain\ValueObjects\SectionLayout;

class ServiceSectionModel extends Model implements HasMedia
{
    use InteractsWithMedia, HasUuids, HasStandardMediaConversions;

    public $incrementing = false; // غیرفعال کردن عدد افزایشی
    protected $keyType = 'string'; // تغییر نوع کلید به رشته
    protected $table = 'service_sections';

    protected $fillable = [
        'service_id',
        'type',
        'settings',
        'order',
        'is_active',
        'video_url',
    ];

    protected $casts = [
        'layout'    => SectionLayout::class, // تبدیل اتوماتیک به Enum
        'settings'  => 'array',              // تبدیل اتوماتیک JSON به آرایه
        'is_active' => 'boolean',
    ];


    public function translations(): HasMany
    {
        // نام ServiceSectionTranslationModel را با نام مدلی که برای ترجمه سکشن‌ها ساخته‌اید جایگزین کنید
        return $this->hasMany(ServiceSectionTranslationModel::class, 'service_section_id');
    }

    /**
     * ۲. متد کمکی برای گرفتن ترجمه زبان فعلی (یا فال‌بک)
     */
    public function getTranslation(?string $locale = null)
    {
        $locale = $locale ?: app()->getLocale();

        // استفاده از کالکشن در حافظه برای جلوگیری از کوئری‌های اضافی
        return $this->translations->where('locale', $locale)->first()
            ?? $this->translations->first();
    }

        /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    */

    public function registerMediaCollections(): void
    {
        $disk = (string) config('media.disk', 'modules');

        // تصویر شاخص (فقط یک عکس مجاز است)
        $this->addMediaCollection('section_image')
            ->useDisk($disk)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        // گالری تصاویر و ویدیوها (می‌تواند شامل چندین فایل باشد)
        $this->addMediaCollection('section_gallery')
            ->useDisk($disk)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/quicktime']);

        // ویدیوی آپلود شده برای سکشن
        $this->addMediaCollection('section_video')
            ->useDisk($disk)
            ->singleFile()
            ->acceptsMimeTypes(['video/mp4', 'video/quicktime', 'video/webm', 'video/x-msvideo', 'video/mpeg', 'video/ogg']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerStandardConversions(
            collections: ['section_image', 'section_gallery'],
            applyWatermark: false
        );

        $this->addMediaConversion('large')
            ->width(1200)
            ->height(1200)
            ->sharpen(10)
            ->nonQueued()
            ->performOnCollections('section_image', 'section_gallery');
    }

    /*
    |--------------------------------------------------------------------------
    | Media Helpers
    |--------------------------------------------------------------------------
    */

    public function getVideoUrlAttribute(): ?string
    {
        $uploaded = $this->getFirstMediaUrl('section_video');
        if (!empty($uploaded)) {
            return $uploaded;
        }

        return $this->attributes['video_url'] ?? null;
    }

    public function getDirectVideoUrlAttribute(): ?string
    {
        return $this->attributes['video_url'] ?? null;
    }

    public function getUploadedVideoUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('section_video') ?: null;
    }

    public function hasUploadedVideo(): bool
    {
        return $this->hasMedia('section_video');
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('section_image');
    }

    public function getFeaturedImageIdAttribute(): ?string
    {
        return $this->getFirstMedia('section_image')?->id;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('section_image', 'large')
            ?: $this->getFirstMediaUrl('section_image')
            ?: null;
    }

    public function getImageWebpUrlAttribute(): ?string
    {
        if (function_exists('media_public_url_for_model')) {
            $url = media_public_url_for_model($this, 'section_image', 'public');
            if ($url) {
                return $url;
            }
        }

        $media = $this->getFirstMedia('section_image');
        if ($media && method_exists($media, 'getWebpUrl')) {
            return $media->getWebpUrl('public');
        }

        return $this->getImageUrlAttribute();
    }

    public function getThumbUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('section_image');
        if (!$media) return null;
        return $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl();
    }

    public function getTitleAttribute(): ?string
    {
        return $this->getTranslation()?->title;
    }

    public function getSubtitleAttribute(): ?string
    {
        return $this->getTranslation()?->subtitle;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getTranslation()?->description;
    }

    public function getGalleryImagesAttribute(): \Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection
    {
        return $this->getMedia('section_gallery');
    }

    public function getGalleryIdsAttribute(): array
    {
        return $this->getMedia('section_gallery')->pluck('id')->map(fn($id) => (string)$id)->toArray();
    }

    public function getGalleryPreviewsAttribute(): array
    {
        return $this->getMedia('section_gallery')->map(function ($media) {
            $url = $media->hasGeneratedConversion('thumb')
                ? $media->getUrl('thumb')
                : ($media->hasGeneratedConversion('preview') ? $media->getUrl('preview') : $media->getUrl());

            return [
                'id'   => (string) $media->id,
                'url'  => $url,
                'name' => $media->file_name,
                'size' => $media->size,
            ];
        })->values()->toArray();
    }


}
