<?php

namespace Studiobarg\Portfolio\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Studiobarg\Media\Infrastructure\Traits\HasStandardMediaConversions;

class PortfolioModel extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia, HasUuids, HasStandardMediaConversions;

    protected $table = 'portfolios';

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'client_name',
        'project_url',
        'start_date',
        'end_date',
        'meta_title',
        'meta_description',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // -------------------------------------------------------------------------
    // Route Binding & URL Resolution
    // -------------------------------------------------------------------------

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        $value = (string) $value;

        // 1. UUID direct lookup (admin routes pass IDs)
        if (Str::isUuid($value)) {
            return static::find($value);
        }

        $locale     = app()->getLocale();
        $morphClass = $this->getMorphClass();
        $types      = array_unique([
            'portfolio', 'Portfolio',
            self::class,
            $morphClass,
        ]);

        $candidates = self::slugLookupCandidates($value, $locale);

        // 2. Exact match within current locale from slugs table
        $portfolioId = DB::table('slugs')
            ->whereIn('model_type', $types)
            ->where('locale', $locale)
            ->whereIn('slug', $candidates)
            ->value('model_id');

        if ($portfolioId) {
            return static::find($portfolioId);
        }

        // 3. Leaf suffix match within current locale
        $leaf = self::slugLeaf($value);
        if ($leaf !== '') {
            $portfolioId = DB::table('slugs')
                ->whereIn('model_type', $types)
                ->where('locale', $locale)
                ->where(function ($q) use ($leaf) {
                    $q->where('slug', $leaf)
                      ->orWhere('slug', 'like', '%/' . $leaf);
                })
                ->value('model_id');

            if ($portfolioId) {
                return static::find($portfolioId);
            }
        }

        // 4. Cross-locale fallback in slugs table
        $portfolioId = DB::table('slugs')
            ->whereIn('model_type', $types)
            ->whereIn('slug', $candidates)
            ->value('model_id');

        if ($portfolioId) {
            return static::find($portfolioId);
        }

        // 5. Check translations table directly
        $portfolioId = PortfolioTranslationModel::query()
            ->where('locale', $locale)
            ->whereIn('slug', $candidates)
            ->value('portfolio_id');

        if ($portfolioId) {
            return static::find($portfolioId);
        }

        return null;
    }

    public static function toRouteSlug(?string $storedSlug, ?string $locale = null): ?string
    {
        if ($storedSlug === null || trim($storedSlug) === '') {
            return null;
        }

        $slug      = trim($storedSlug, '/');
        $locale    = $locale ?: (app()->getLocale() ?: 'fa');
        $supported = array_unique(array_merge(['fa', 'en', $locale], (array) config('locale.supported', ['fa', 'en'])));

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($supported as $loc) {
                $prefix = $loc . '/portfolios/';
                if (str_starts_with($slug, $prefix)) {
                    $slug    = substr($slug, strlen($prefix));
                    $changed = true;
                }
            }
            foreach (['portfolios/', 'portfolio/'] as $prefix) {
                if (str_starts_with($slug, $prefix)) {
                    $slug    = substr($slug, strlen($prefix));
                    $changed = true;
                }
            }
        }

        $slug = preg_replace('#^\d{4}/\d{1,2}/#', '', $slug);
        $slug = preg_replace('#^\d{4}/#', '', $slug);

        return $slug !== '' ? $slug : null;
    }

    public static function slugLookupCandidates(string $routeParam, ?string $locale = null): array
    {
        $param = trim($routeParam, '/');
        $locale = $locale ?: (app()->getLocale() ?: 'fa');
        $supported = config('locale.supported', ['fa', 'en']);

        $clean = self::toRouteSlug($param, $locale) ?? $param;

        $candidates = [
            $param,
            $clean,
            'portfolios/' . $param,
            'portfolios/' . $clean,
            $locale . '/portfolios/' . $param,
            $locale . '/portfolios/' . $clean,
        ];

        foreach ($supported as $loc) {
            $candidates[] = $loc . '/portfolios/' . $param;
            $candidates[] = $loc . '/portfolios/' . $clean;
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    public static function slugLeaf(?string $slug): string
    {
        if ($slug === null || trim($slug) === '') {
            return '';
        }
        $parts = array_filter(explode('/', trim($slug, '/')));
        return end($parts) ?: '';
    }

    public function url(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        $slug = $this->getSlugForLocale($locale);
        if (!$slug) {
            return null;
        }

        $portfolioParam = self::toRouteSlug($slug, $locale) ?: $slug;

        try {
            if (!\Illuminate\Support\Facades\Route::has('front.portfolios.show')) {
                return null;
            }

            return route('front.portfolios.show', [
                'locale'    => $locale,
                'portfolio' => $portfolioParam,
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function sections(): HasMany
    {
        return $this->hasMany(PortfolioSectionModel::class, 'portfolio_id');
    }

    public function slugs(): HasMany
    {
        return $this->hasMany(\Studiobarg\Slug\Infrastructure\Models\SlugModel::class, 'model_id')
            ->where('model_type', 'portfolio');
    }

    public function getSlugForLocale(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        if ($this->relationLoaded('slugs')) {
            $val = $this->slugs->firstWhere('locale', $locale)?->slug
                ?? $this->slugs->first()?->slug;
        } else {
            $val = $this->slugs()->where('locale', $locale)->value('slug')
                ?? $this->slugs()->value('slug');
        }

        if (!$val) {
            return null;
        }

        $parts = array_filter(explode('/', $val));
        return end($parts) ?: $val;
    }

    public function getSlugAttribute(): ?string
    {
        return $this->getSlugForLocale(app()->getLocale());
    }

    public function getSlugFaAttribute(): ?string
    {
        return $this->getSlugForLocale('fa');
    }

    public function getSlugEnAttribute(): ?string
    {
        return $this->getSlugForLocale('en');
    }

    public function getClientNameForLocale(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        if ($this->relationLoaded('translations')) {
            $trans = $this->translations->firstWhere('locale', $locale)
                     ?? $this->translations->first();
            if (!empty($trans?->client_name)) {
                return $trans->client_name;
            }
        } else {
            $val = $this->translations()->where('locale', $locale)->value('client_name')
                ?? $this->translations()->value('client_name');
            if (!empty($val)) {
                return $val;
            }
        }

        return $this->attributes['client_name'] ?? null;
    }

    public function getClientNameAttribute(): ?string
    {
        return $this->getClientNameForLocale(app()->getLocale());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PortfolioTranslationModel::class, 'portfolio_id');
    }

    public function translation(?string $locale = null): ?PortfolioTranslationModel
    {
        $locale = $locale ?: app()->getLocale();

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $locale)
                ?? $this->translations->first();
        }

        return $this->translations()->where('locale', $locale)->first()
            ?? $this->translations()->first();
    }

    public static function serviceLinksEnabled(): bool
    {
        return (bool) config('portfolio.service_links', false)
            && class_exists(\Studiobarg\Service\Infrastructure\Models\ServiceModel::class);
    }

    /** @param array<int|string, mixed> $relations */
    public static function withServiceRelations(array $relations, string $relation = 'services'): array
    {
        return self::serviceLinksEnabled() ? array_merge($relations, [$relation]) : $relations;
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(
            \Studiobarg\Service\Infrastructure\Models\ServiceModel::class,
            'portfolio_service',
            'portfolio_id',
            'service_id'
        );
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Studiobarg\Category\Infrastructure\EloquentCategory::class, 'category_id');
    }

    // -------------------------------------------------------------------------
    // Media Collections
    // -------------------------------------------------------------------------

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image_large')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('featured_image_small')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('gallery')
            ->useDisk('public')
            ->onlyKeepLatest(20)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('documents')
            ->useDisk('public')
            ->acceptsMimeTypes([
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPortfolioConversions(['featured_image_large', 'featured_image_small', 'gallery']);
    }

    /*
    |--------------------------------------------------------------------------
    | Media Accessors
    |--------------------------------------------------------------------------
    */

    public function getFeaturedImageUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('featured_image_large', 'featured_large')
            ?: $this->getFirstMediaUrl('featured_image_large')
            ?: $this->getFirstMediaUrl('featured_image_small', 'featured_small')
            ?: $this->getFirstMediaUrl('featured_image_small')
            ?: null;
    }

    public function getFeaturedImageWebpUrlAttribute(): ?string
    {
        if (function_exists('media_public_url_for_model')) {
            $url = media_public_url_for_model($this, 'featured_image_large', 'featured_large')
                ?: media_public_url_for_model($this, 'featured_image_large', 'public')
                ?: media_public_url_for_model($this, 'featured_image_small', 'featured_small')
                ?: media_public_url_for_model($this, 'featured_image_small', 'public');
            if ($url) {
                return $url;
            }
        }

        $media = $this->getFirstMedia('featured_image_large') ?: $this->getFirstMedia('featured_image_small');
        if ($media && method_exists($media, 'getWebpUrl')) {
            return $media->getWebpUrl('featured_large') ?: $media->getWebpUrl('public');
        }

        return $this->featured_image_url;
    }
}
