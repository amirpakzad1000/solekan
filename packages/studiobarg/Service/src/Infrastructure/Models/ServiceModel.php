<?php

namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Studiobarg\Service\Domain\ValueObjects\ServiceStatus;
use Studiobarg\Seo\Infrastructure\Traits\HasSeo;
use Studiobarg\Media\Infrastructure\Traits\HasStandardMediaConversions;

class ServiceModel extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia, HasSeo, HasStandardMediaConversions;

    protected $table = 'services';
    public $incrementing = false;
    protected $keyType = 'string';

    // فیلدهایی که در جدول ترجمه ذخیره می‌شوند
    public array $translatedAttributes = [
        'title', 'description', 'short_description', 'meta_title', 'meta_description', 'slug', 'meta_keywords', 'locale'
    ];

    // فیلدهای جدول اصلی (فیلدهای مدیا حذف شدند چون Spatie آنها را هندل می‌کند)
    protected $fillable = [
        'id',
        'category_id',
        'status',
        'is_featured',
        'published_at',
        'order',
    ];

    // تبدیل تایپ‌ها (Casting) دیتابیس به Value Object های لایه Domain
    protected $casts = [
        'status' => ServiceStatus::class, // Enum Cast
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'tags' => 'array',
    ];

    // === روابط (Relationships) ===

    public function sections(): HasMany
    {
        return $this->hasMany(ServiceSectionModel::class, 'service_id')->orderBy('order');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(ServicePlanModel::class, 'service_id')->orderBy('order');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ServiceTranslationModel::class, 'service_id');
    }

    public function slugs(): HasMany
    {
        return $this->hasMany(\Studiobarg\Slug\Infrastructure\Models\SlugModel::class, 'model_id')
            ->where('model_type', 'service');
    }

    public function tags(): BelongsToMany
    {
        // نکته: اگر از ماژول جداگانه‌ای برای Tag استفاده می‌کنید مطمئن شوید کلاس Tag ایمپورت شده باشد
        return $this->belongsToMany(\Studiobarg\Tag\Infrastructure\Models\TagModel::class, 'service_tag', 'service_id', 'tag_id');
    }

    public function category(): BelongsTo
    {
        if (class_exists(\Studiobarg\Category\Infrastructure\EloquentCategory::class)) {
            return $this->belongsTo(\Studiobarg\Category\Infrastructure\EloquentCategory::class, 'category_id');
        }
        throw new \RuntimeException('Category model class not found. Please ensure Category module is installed.');
    }

    // === Scopes ===

    public function scopePublished(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('status', ServiceStatus::PUBLISHED->value);
    }


    // === متدهای کمکی ترجمه ===

    public function getTranslation(?string $locale = null): ?Model
    {
        $locale = $locale ?: app()->getLocale();

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $locale) ?? $this->translations->first();
        }

        return $this->translations()->where('locale', $locale)->first() ?? $this->translations()->first();
    }

    public function getTitleAttribute(): ?string
    {
        return $this->getTranslation()?->title;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getTranslation()?->description;
    }

    public function getSlugForLocale(string $locale): ?string
    {
        if ($this->relationLoaded('slugs')) {
            $slugRecord = $this->slugs
                ->where('locale', $locale)
                ->where('status', 'active')
                ->first();
            $val = $slugRecord?->slug;
        } else {
            $val = \Studiobarg\Slug\Infrastructure\Models\SlugModel::query()
                ->where('model_type', 'service')
                ->where('model_id', $this->id)
                ->where('locale', $locale)
                ->where('status', 'active')
                ->value('slug');
        }

        if (!$val) {
            return null;
        }

        $parts = array_filter(explode('/', $val));
        return end($parts) ?: $val;
    }

    public function getSlugFaAttribute(): ?string
    {
        return $this->getSlugForLocale('fa');
    }

    public function getSlugEnAttribute(): ?string
    {
        return $this->getSlugForLocale('en');
    }

    public function getSlugAttribute(): ?string
    {
        return $this->getSlugForLocale(app()->getLocale());
    }

    public function getTitleFaAttribute(): ?string
    {
        return $this->translations->firstWhere('locale', 'fa')?->title;
    }

    public function getTitleEnAttribute(): ?string
    {
        return $this->translations->firstWhere('locale', 'en')?->title;
    }

    public function getDescriptionFaAttribute(): ?string
    {
        return $this->translations->firstWhere('locale', 'fa')?->description;
    }

    public function getDescriptionEnAttribute(): ?string
    {
        return $this->translations->firstWhere('locale', 'en')?->description;
    }

    public function getShortDescriptionAttribute(): ?string
    {
        return $this->getTranslation()?->short_description;
    }

    public function getMetaTitleAttribute(): ?string
    {
        return $this->getTranslation()?->meta_title;
    }

    public function getMetaDescriptionAttribute(): ?string
    {
        return $this->getTranslation()?->meta_description;
    }

    /**
     * Resolve model for route-model binding using slug from translations table.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? 'slug';

        if ($field === 'slug') {
            $slugRecord = \Studiobarg\Slug\Infrastructure\Models\SlugModel::query()
                ->where('model_type', 'service')
                ->where('status', 'active')
                ->where(function ($q) use ($value) {
                    $q->where('slug', $value)
                      ->orWhere('slug', 'like', "%/{$value}");
                })
                ->first();

            return $slugRecord ? static::query()->find($slugRecord->model_id) : null;
        }

        return parent::resolveRouteBinding($value, $field);
    }

    /**
     * Generate the front-end URL path for this service.
     */
    public function path(): string
    {
        $locale = app()->getLocale();
        $slug = $this->slug;

        if (!$slug) {
            return route('services.index', ['locale' => $locale]);
        }

        if ($this->category && $this->category->slug ?? null) {
            return route('services.category.service.show', [
                'locale' => $locale,
                'category' => $this->category->slug,
                'service' => $slug,
            ]);
        }

        return route('services.category.show', [
            'locale' => $locale,
            'slug' => $slug,
        ]);
    }

    // === سئو (SEO) ===

    protected function getSeoContext(): string
    {
        return 'service';
    }

    /*
    |--------------------------------------------------------------------------
    | Media (Spatie Media Library)
    |--------------------------------------------------------------------------
    */

    public function registerMediaCollections(): void
    {
        $disk = (string) config('media.disk', 'modules');

        // تصویر شاخص (فقط یک عکس مجاز است)
        $this->addMediaCollection('featured_image')
            ->useDisk($disk)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        // آیکون (فقط یک عکس مجاز است)
        $this->addMediaCollection('icon')
            ->useDisk($disk)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);

        // بنر (فقط یک عکس مجاز است)
        $this->addMediaCollection('banner')
            ->useDisk($disk)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        // ویدیوی دمو / هاور کارت در صفحه اصلی
        $this->addMediaCollection('demo_video')
            ->useDisk($disk)
            ->singleFile()
            ->acceptsMimeTypes(['video/mp4', 'video/webm', 'video/quicktime']);

        // گالری تصاویر و ویدیوها (می‌تواند شامل چندین فایل باشد)
        $this->addMediaCollection('gallery')
            ->useDisk($disk)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/quicktime']);

        // تصاویر بخش هیرو (Hero Section)
        foreach (['hero_1', 'hero_2', 'hero_3'] as $heroCollection) {
            $this->addMediaCollection($heroCollection)
                ->useDisk($disk)
                ->singleFile()
                ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
        }

        // اسناد و فایل‌های ضمیمه
        $this->addMediaCollection('documents')
            ->useDisk($disk)
            ->acceptsMimeTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerStandardConversions(
            collections: ['featured_image', 'gallery', 'banner', 'icon', 'hero_1', 'hero_2', 'hero_3'],
            applyWatermark: false
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Media Helpers
    |--------------------------------------------------------------------------
    */

    public function getFeaturedImageUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('featured_image');
    }

    public function getFeaturedImageWebpUrlAttribute(): ?string
    {
        if (function_exists('media_public_url_for_model')) {
            $url = media_public_url_for_model($this, 'featured_image', 'public');
            if ($url) {
                return $url;
            }
        }

        $media = $this->getFirstMedia('featured_image');
        if ($media && method_exists($media, 'getWebpUrl')) {
            return $media->getWebpUrl('public');
        }

        return $this->getFirstMediaUrl('featured_image') ?: null;
    }

    public function getFeaturedImageIdAttribute(): ?string
    {
        return $this->getFirstMedia('featured_image')?->id;
    }

    public function getIconUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('icon');
    }

    public function getIconWebpUrlAttribute(): ?string
    {
        if (function_exists('media_public_url_for_model')) {
            $url = media_public_url_for_model($this, 'icon', 'public');
            if ($url) {
                return $url;
            }
        }

        $media = $this->getFirstMedia('icon');
        if ($media && method_exists($media, 'getWebpUrl')) {
            return $media->getWebpUrl('public');
        }

        return $this->getFirstMediaUrl('icon') ?: null;
    }

    public function getIconIdAttribute(): ?string
    {
        return $this->getFirstMedia('icon')?->id;
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('banner');
    }

    public function getBannerWebpUrlAttribute(): ?string
    {
        if (function_exists('media_public_url_for_model')) {
            $url = media_public_url_for_model($this, 'banner', 'public');
            if ($url) {
                return $url;
            }
        }

        $media = $this->getFirstMedia('banner');
        if ($media && method_exists($media, 'getWebpUrl')) {
            return $media->getWebpUrl('public');
        }

        return $this->getFirstMediaUrl('banner') ?: null;
    }

    public function getBannerIdAttribute(): ?string
    {
        return $this->getFirstMedia('banner')?->id;
    }

    public function getDemoVideoUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('demo_video') ?: null;
    }

    public function getGalleryImagesAttribute(): MediaCollection
    {
        return $this->getMedia('gallery');
    }

    public function getGalleryIdsAttribute(): array
    {
        return $this->getMedia('gallery')->pluck('id')->map(fn($id) => (string)$id)->toArray();
    }

    public function getGalleryPreviewsAttribute(): array
    {
        return $this->getMedia('gallery')->map(function ($media) {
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

    public function getHeroImageIdAttribute(): ?string
    {
        return $this->getFirstMedia('hero_1')?->id;
    }

    public function getHeroImageUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('hero_1') ?: null;
    }

    public function getHeroImage2IdAttribute(): ?string
    {
        return $this->getFirstMedia('hero_2')?->id;
    }

    public function getHeroImage2UrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('hero_2') ?: null;
    }

    public function getHeroImage3IdAttribute(): ?string
    {
        return $this->getFirstMedia('hero_3')?->id;
    }

    public function getHeroImage3UrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('hero_3') ?: null;
    }

    /**
     * Resolve localized hero configuration for the given locale.
     */
    public function heroDataForLocale(?string $locale = null): array
    {
        $locale = $locale ?: app()->getLocale();
        $translation = $this->translations->firstWhere('locale', $locale);
        $data = $translation?->hero_data;

        return is_array($data) ? $data : [];
    }

    public function getDocumentsAttribute(): MediaCollection
    {
        return $this->getMedia('documents');
    }
}
