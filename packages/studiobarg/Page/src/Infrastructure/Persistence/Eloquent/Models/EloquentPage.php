<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Studiobarg\Media\Infrastructure\Traits\HasStandardMediaConversions;
use Studiobarg\Seo\Infrastructure\Traits\HasSeo;

/**
 * Eloquent Model: Page
 *
 * Infrastructure-level Eloquent model for Page persistence.
 * Supports hero (single), gallery (multiple), and About page section images (single per key).
 */
class EloquentPage extends Model implements HasMedia
{
    /** Slug for the About page; section images only apply to this page. */
    public const SLUG_ABOUT_US = 'about-us';

    /** Slug for the Contact page; FAQ builder applies to this page. */
    public const SLUG_CONTACT_US = 'contact-us';

    /** Page template identifiers. */
    public const TEMPLATE_DEFAULT = 'default';
    public const TEMPLATE_ABOUT_US = 'about_us';

    /**
     * About page section media collection keys (single-file each).
     * Used only when page slug is about-us.
     */
    public const ABOUT_SECTION_COLLECTIONS = [
        'about_others_left',
        'about_others_right',
        'about_grid_1',
        'about_grid_2',
        'about_grid_3',
        'about_mission_1',
        'about_mission_2',
        'about_team_1',
        'about_team_2',
        'about_team_3',
        'about_team_4',
        'about_service_cover',
        'about_visit_cover',
    ];

    use HasFactory, HasSeo, HasUlids, InteractsWithMedia, HasStandardMediaConversions;

    protected $table = 'pages';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'title',
        'content',
        'template',
    ];

    public function slugs(): HasMany
    {
        return $this->hasMany(\Studiobarg\Slug\Infrastructure\Models\SlugModel::class, 'model_id')
            ->where('model_type', 'page');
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

    /**
     * Get the page URL.
     */
    public function getUrlAttribute()
    {
        $slug = $this->slug ?: $this->id;
        return route('pages.show', ['locale' => app()->getLocale(), 'slug' => $slug]);
    }

    /**
     * Get the page excerpt.
     */
    public function getExcerptAttribute()
    {
        return Str::limit(strip_tags($this->content ?? ''), 160);
    }

    /**
     * Get the SEO context for this model.
     * Override HasSeo trait method to return PAGE context.
     */
    protected function getSeoContext(): \Studiobarg\Seo\Domain\ValueObjects\SeoContextType
    {
        return \Studiobarg\Seo\Domain\ValueObjects\SeoContextType::fromString('page');
    }

    /**
     * Locale-specific translations (title, slug, body_html, seo).
     * Not eager-loaded by default so existing flows are unchanged.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslationModel::class, 'page_id');
    }

    /**
     * FAQ items (per locale); ordered by sort_order.
     */
    public function faqItems(): HasMany
    {
        return $this->hasMany(PageFaqItemModel::class, 'page_id')->orderBy('sort_order');
    }

    /**
     * Register media collections: hero (single), gallery (multiple), About section images (single each).
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('gallery')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        foreach (self::ABOUT_SECTION_COLLECTIONS as $collection) {
            $this->addMediaCollection($collection)
                ->useDisk('public')
                ->singleFile()
                ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
        }
    }

    /**
     * Register media conversions (no watermark for static pages).
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $collections = array_merge(['hero', 'gallery'], self::ABOUT_SECTION_COLLECTIONS);
        $this->registerMinimalConversions($collections);
    }
}

