<?php


namespace Studiobarg\Article\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Studiobarg\Article\Infrastructure\Database\Factories\ArticleFactory;
use Studiobarg\Media\Infrastructure\Traits\HasStandardMediaConversions;
use Studiobarg\Seo\Infrastructure\Traits\HasSeo;

class ArticleModel extends Model implements HasMedia
{
    use HasFactory, HasUuids, InteractsWithMedia, SoftDeletes, HasStandardMediaConversions, HasSeo;

    // -------------------------------------------------------------------------
    // Config
    // -------------------------------------------------------------------------

    protected static function newFactory(): ArticleFactory
    {
        return ArticleFactory::new();
    }

    protected $table = 'articles';
    protected $keyType = 'string';
    public $incrementing = false;
    protected string $seoContext = 'article';

    /**
     * فیلدهای محتوایی (title, slug, body, excerpt, ...) در این مدل نیستند.
     * آن‌ها در ArticleTranslationModel زندگی می‌کنند.
     */
    protected $fillable = [
        'author_id',
        'category_id',
        'status',
        'published_at',
        'scheduled_at',
        'is_featured',
        'priority',
        'internal_note',
        'updated_by',
        'approved_by',
        'approved_at',
        'reading_time',
        'views',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'approved_at' => 'datetime',
        'is_featured' => 'boolean',
        'priority' => 'integer',
        'reading_time' => 'integer',
        'views' => 'integer',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];


    // -------------------------------------------------------------------------
    // Route Binding — slug-based via central slugs table / Slug module
    // -------------------------------------------------------------------------

    public function getRouteKeyName(): ?string
    {
        return 'id';
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        $value = (string) $value;

        // 1. UUID direct lookup (admin routes pass IDs)
        if (\Illuminate\Support\Str::isUuid($value)) {
            return static::find($value) ?? null;
        }

        // 2. Delegate slug lookup to unified Slug Contract
        $resolver = app(\Studiobarg\Article\Domain\Contracts\ArticleSlugResolverInterface::class);
        $articleId = $resolver->findArticleIdBySlug($value, app()->getLocale());

        if ($articleId) {
            return static::find($articleId);
        }

        // 6. seo_meta fallback
        if (\Illuminate\Support\Facades\Schema::hasTable('seo_meta')) {
            $locale = (string) (app()->getLocale() ?: 'fa');
            $types = ['article', 'Article', static::class];
            $candidates = self::slugLookupCandidates($value, $locale);
            $leaf = self::slugLeaf($value);

            $articleId = DB::table('seo_meta')
                ->whereIn('model_type', $types)
                ->where('locale', $locale)
                ->whereIn('slug', $candidates)
                ->value('model_id');

            if ($articleId) {
                return static::find($articleId);
            }

            if ($leaf !== '') {
                $articleId = DB::table('seo_meta')
                    ->whereIn('model_type', $types)
                    ->where('locale', $locale)
                    ->where(function ($q) use ($leaf) {
                        $q->where('slug', $leaf)
                          ->orWhere('slug', 'like', '%/' . $leaf);
                    })
                    ->value('model_id');

                if ($articleId) {
                    return static::find($articleId);
                }
            }

            $articleId = DB::table('seo_meta')
                ->whereIn('model_type', $types)
                ->whereIn('slug', $candidates)
                ->value('model_id');

            if ($articleId) {
                return static::find($articleId);
            }
        }

        return null;
    }

    /**
     * Strip "{locale}/articles/{year}/{month}/" (or "articles/") prefixes from a stored
     * full slug so it can be passed to route('articles.show', ['article' => ...]) without
     * duplicating the locale/articles prefix already present on the route.
     *
     * Example: "en/articles/2026/11/my-seo-article" → "my-seo-article"
     */
    public static function toRouteSlug(?string $storedSlug, ?string $locale = null): ?string
    {
        if ($storedSlug === null || trim($storedSlug) === '') {
            return null;
        }

        $slug      = trim($storedSlug, '/');
        $locale    = $locale ?: (app()->getLocale() ?: 'fa');
        $supported = array_unique(array_merge(['fa', 'en', $locale], (array) config('locale.supported', ['fa', 'en'])));

        // 1. Strip locale + "articles/" prefix iteratively (handles double-encoding)
        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($supported as $loc) {
                $prefix = $loc . '/articles/';
                if (str_starts_with($slug, $prefix)) {
                    $slug    = substr($slug, strlen($prefix));
                    $changed = true;
                }
            }
            if (str_starts_with($slug, 'articles/')) {
                $slug    = substr($slug, strlen('articles/'));
                $changed = true;
            }
        }

        // 2. Strip leading date segments: YYYY/MM/ or YYYY/
        $slug = preg_replace('#^\d{4}/\d{1,2}/#', '', $slug);
        $slug = preg_replace('#^\d{4}/#', '', $slug);

        return $slug !== '' ? $slug : null;
    }

    /**
     * Candidate stored-slug values for a route parameter.
     *
     * @return list<string>
     */
    public static function slugLookupCandidates(string $routeParam, ?string $locale = null): array
    {
        $param = trim($routeParam, '/');
        $locale = $locale ?: (app()->getLocale() ?: 'fa');
        $supported = config('locale.supported', ['fa', 'en']);

        $clean = self::toRouteSlug($param, $locale) ?? $param;

        $candidates = [
            $param,
            $clean,
            'articles/' . $param,
            'articles/' . $clean,
            $locale . '/articles/' . $param,
            $locale . '/articles/' . $clean,
        ];

        foreach ($supported as $loc) {
            $candidates[] = $loc . '/articles/' . $param;
            $candidates[] = $loc . '/articles/' . $clean;
        }

        return array_values(array_unique(array_filter($candidates)));
    }

    public static function slugLeaf(string $slug): string
    {
        $parts = array_values(array_filter(explode('/', trim($slug, '/'))));

        return $parts === [] ? '' : (string) end($parts);
    }


    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function translations(): HasMany
    {
        return $this->hasMany(ArticleTranslationModel::class, 'article_id');
    }

    public function translationForLocale(string $locale): ?ArticleTranslationModel
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    public function seoMetaForLocale(string $locale): ?object
    {
        if ($this->relationLoaded('seoMetas')) {
            return $this->seoMetas->firstWhere('locale', $locale);
        }
        return $this->seoMetas()->where('locale', $locale)->first();
    }

    /** Save localized settings without wiping the unique SEO metadata slug. */
    public function saveArticleSeo(array $settings): void
    {
        foreach ($settings as $locale => &$data) {
            if (!is_array($data)) {
                continue;
            }
            $existingSlug = $this->seoMetaForLocale($locale)?->slug;
            $data['slug'] = $this->getSlugForLocale($locale, false) ?: ($existingSlug ?: (string) $this->id);
        }
        unset($data);
        $this->saveSeo($settings);
    }

    public function getSeoMetaAttribute(): ?object
    {
        $fallback = (string) config('app.fallback_locale', 'fa');
        return $this->seoMetaForLocale($fallback)
            ?? $this->getRelationValue('seoMeta');
    }

    public function translation(string $locale): ?ArticleTranslationModel
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    public function category(): BelongsTo
    {
        $categoryModel = match (true) {
            class_exists(\Studiobarg\Category\Infrastructure\EloquentCategory::class)
            => \Studiobarg\Category\Infrastructure\EloquentCategory::class,
            default => throw new \RuntimeException(
                'Category model not found. Ensure the Category module is installed.'
            ),
        };

        return $this->belongsTo($categoryModel, 'category_id');
    }

    public function author(): BelongsTo
    {
        $userModel = match (true) {
            class_exists(\Studiobarg\User\Infrastructure\Persistence\Models\UserModel::class)
            => \Studiobarg\User\Infrastructure\Persistence\Models\UserModel::class,
            class_exists(\App\Models\User::class)
            => \App\Models\User::class,
            default => throw new \RuntimeException(
                'User model not found. Ensure the User module is installed.'
            ),
        };

        return $this->belongsTo($userModel, 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'article_tag',
            'article_id',
            'tag_id'
        );
    }

    public function liveEdits(): HasMany
    {
        return $this->hasMany(ArticleLiveEditModel::class, 'article_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevisionModel::class, 'article_id')
            ->orderByDesc('created_at');
    }

    // -------------------------------------------------------------------------
    // Media Collections
    // -------------------------------------------------------------------------

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('thumbnail')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('articles')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('icon')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);

        $this->addMediaCollection('banner')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('gallery')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/quicktime']);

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
        $this->registerStandardConversions(
            collections: ['thumbnail', 'gallery', 'banner', 'icon'],
            applyWatermark: true
        );
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopePublished($query)
    {
        return $query->where($this->qualifyColumn('status'), 'published')
            ->whereNotNull($this->qualifyColumn('published_at'))
            ->where($this->qualifyColumn('published_at'), '<=', now())
            ->where(fn ($q) => $q->whereNull($this->qualifyColumn('scheduled_at'))
                ->orWhere($this->qualifyColumn('scheduled_at'), '<=', now()));
    }

    /** Public content must have an approved translation for the requested locale. */
    public function scopeWithPublicTranslation($query, string $locale)
    {
        return $query->whereHas('translations', fn ($translation) => $translation
            ->where('locale', $locale)
            ->where('translation_status', 'ready')
            ->whereNotNull('title')
            ->whereRaw("TRIM(title) <> ''"));
    }

    public function scopeDraft($query)
    {
        return $query->where($this->qualifyColumn('status'), 'draft');
    }

    public function scopeFeatured($query)
    {
        return $query->where($this->qualifyColumn('is_featured'), true);
    }

    public function scopeScheduled($query)
    {
        return $query->where($this->qualifyColumn('status'), 'scheduled')
            ->whereNotNull($this->qualifyColumn('scheduled_at'))
            ->where($this->qualifyColumn('scheduled_at'), '>', now());
    }

    public function getSlugForLocale(?string $locale = null, bool $allowFallback = true): ?string
    {
        $locale = $locale ?: app()->getLocale();
        $morphClass = $this->getMorphClass();

        // 1. First, check central slugs table
        $val = DB::table('slugs')
            ->whereIn('model_type', ['article', 'Article', self::class, \Studiobarg\Article\Domain\Entities\Article::class, $morphClass])
            ->where('model_id', $this->id)
            ->where('locale', $locale)
            ->when(!$allowFallback, fn ($query) => $query->where('status', 'active'))
            ->value('slug');

        // 2. If not found in slugs, check central seo_meta table
        if (!$val) {
            $val = DB::table('seo_meta')
                ->whereIn('model_type', ['article', 'Article', self::class, \Studiobarg\Article\Domain\Entities\Article::class, $morphClass])
                ->where('model_id', $this->id)
                ->where('locale', $locale)
                ->value('slug');
        }

        // 3. Admin/legacy consumers can explicitly retain cross-locale fallback.
        if (!$val && $allowFallback) {
            $val = DB::table('slugs')
                ->whereIn('model_type', ['article', 'Article', self::class, \Studiobarg\Article\Domain\Entities\Article::class, $morphClass])
                ->where('model_id', $this->id)
                ->value('slug');
        }

        if (!$val) {
            return null;
        }

        // Return route-ready relative path (e.g. "2026/11/my-slug"), never the
        // full "{locale}/articles/..." prefix — that would duplicate in route().
        return self::toRouteSlug($val, $locale) ?: $val;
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

    /**
     * Absolute frontend URL for this article in the given locale.
     */
    public function url(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        $slug = $this->getSlugForLocale($locale);
        if (!$slug) {
            return null;
        }

        $articleParam = self::toRouteSlug($slug, $locale) ?: $slug;

        try {
            if (!\Illuminate\Support\Facades\Route::has('articles.show')) {
                return null;
            }

            return route('articles.show', [
                'locale' => $locale,
                'article' => $articleParam,
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    public function getUrlAttribute(): ?string
    {
        return $this->url();
    }

    public function getLinkAttribute(): ?string
    {
        return $this->url();
    }

    public function path(?string $locale = null): ?string
    {
        return $this->url($locale);
    }

    public function getFeaturedImageIdAttribute(): ?string
    {
        $media = $this->getFirstMedia('thumbnail')
            ?: $this->getFirstMedia('articles')
            ?: $this->getFirstMedia('banner');

        return $media ? (string) $media->id : null;
    }

    public function setFeaturedImageIdAttribute($value): void
    {
        // Virtual attribute backed by Spatie media collection 'thumbnail'.
        // Intentionally no-op to prevent Eloquent from attempting to persist to the articles table.
    }

    public function getFeaturedImageWebpUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('thumbnail')
            ?: $this->getFirstMedia('articles')
            ?: $this->getFirstMedia('banner');

        if (!$media) {
            return null;
        }

        if (method_exists($media, 'getWebpUrl')) {
            $webp = $media->getWebpUrl('public') ?: $media->getWebpUrl();
            if ($webp !== '') {
                return $webp;
            }
        }

        return $this->featured_image_url;
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('thumbnail')
            ?: $this->getFirstMedia('articles')
            ?: $this->getFirstMedia('banner');

        if (!$media) {
            return null;
        }

        if ($media->hasGeneratedConversion('preview')) {
            return $media->getUrl('preview');
        }

        if ($media->hasGeneratedConversion('thumb')) {
            return $media->getUrl('thumb');
        }

        return $media->getUrl();
    }
}
