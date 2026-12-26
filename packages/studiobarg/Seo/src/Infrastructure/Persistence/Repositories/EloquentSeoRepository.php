<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Persistence\Repositories;

use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\Entities\SeoMeta;
use Studiobarg\Seo\Domain\Entities\SlugHistory;
use Studiobarg\Seo\Domain\ValueObjects\CanonicalUrl;
use Studiobarg\Seo\Domain\ValueObjects\MetaDescription;
use Studiobarg\Seo\Domain\ValueObjects\MetaTitle;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSlugHistory;

final class EloquentSeoRepository implements SeoRepositoryInterface
{
    public function save(SeoMeta $seoMeta): void
    {
        $eloquent = EloquentSeoMeta::find($seoMeta->id());

        $data = [
            'id' => $seoMeta->id(),
            'model_id' => $seoMeta->seoableId(),
            'model_type' => $seoMeta->seoableType(),
            'context' => $seoMeta->context()->value,
            'slug' => $seoMeta->slug(),
            'locale' => $seoMeta->locale(),
            'meta_title' => $seoMeta->metaTitle()?->value(),
            'meta_description' => $seoMeta->metaDescription()?->value(),
            'meta_keywords' => $seoMeta->metaKeywords(),
            'canonical' => $seoMeta->canonical()?->value(),
            'robots' => $seoMeta->robots(),
            'hreflang' => $seoMeta->hreflang(),
            'og' => $seoMeta->og(),
            'twitter' => $seoMeta->twitter(),
            'structured_data' => $seoMeta->structuredData(),
            'schema_type' => $seoMeta->schemaType(),
            'sitemap_priority' => $seoMeta->sitemapPriority(),
            'sitemap_changefreq' => $seoMeta->sitemapChangefreq(),
            'is_active' => $seoMeta->isActive(),
        ];

        if ($eloquent === null) {
            EloquentSeoMeta::create($data);
        } else {
            $eloquent->update($data);
        }
    }

    public function findById(string $id): ?SeoMeta
    {
        $eloquent = EloquentSeoMeta::find($id);

        if ($eloquent === null) {
            return null;
        }

        return $this->toDomain($eloquent);
    }

    public function findBySeoable(string $seoableId, string $seoableType, ?string $locale = null): ?SeoMeta
    {
        $types = [$seoableType];
        $map = \Illuminate\Database\Eloquent\Relations\Relation::morphMap();
        $model = $map[$seoableType] ?? $seoableType;
        $types[] = $model;
        foreach ($map as $alias => $class) {
            if ($class === $model) { $types[] = $alias; }
        }

        $query = EloquentSeoMeta::where('model_id', $seoableId)
            ->whereIn('model_type', array_unique($types));

        if ($locale !== null) {
            $query->where('locale', $locale);
        }

        if ($locale === null) {
            $query->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [(string) config('seo.default_locale')]);
        }
        $eloquent = $query->orderBy('id')->first();

        if ($eloquent === null) {
            return null;
        }

        return $this->toDomain($eloquent);
    }

    public function findBySlugAndContext(string $slug, string $context): ?SeoMeta
    {
        $eloquent = EloquentSeoMeta::where('slug', $slug)
            ->where('context', $context)
            ->where('is_active', true)
            ->whereIn('locale', array_unique([app()->getLocale(), (string) config('seo.default_locale')]))
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [app()->getLocale()])
            ->orderBy('id')->first();

        if ($eloquent === null) {
            return null;
        }

        return $this->toDomain($eloquent);
    }

    public function delete(string $id): void
    {
        EloquentSeoMeta::where('id', $id)->delete();
    }

    public function saveSlugHistory(SlugHistory $slugHistory): void
    {
        EloquentSlugHistory::create([
            'id' => $slugHistory->id(),
            'seo_meta_id' => $slugHistory->seoMetaId(),
            'old_slug' => $slugHistory->oldSlug(),
            'new_slug' => $slugHistory->newSlug(),
            'created_at' => $slugHistory->createdAt(),
        ]);
    }

    public function findSlugHistoryByOldSlug(string $oldSlug, string $context): ?SlugHistory
    {
        $eloquent = EloquentSlugHistory::where('old_slug', $oldSlug)
            ->whereHas('seoMeta', function ($query) use ($context) {
                $query->where('context', $context);
            })
            ->orderBy('created_at', 'desc')
            ->first();

        if ($eloquent === null) {
            return null;
        }

        return new SlugHistory(
            $eloquent->id,
            $eloquent->seo_meta_id,
            $eloquent->old_slug,
            $eloquent->new_slug
        );
    }

    public function findAllForSitemap(string $context, bool $activeOnly = true): array
    {
        $query = EloquentSeoMeta::select([
            'id',
            'model_id',
            'model_type',
            'context',
            'locale',
            'slug',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'canonical',
            'robots',
            'hreflang',
            'og',
            'twitter',
            'structured_data',
            'schema_type',
            'sitemap_priority',
            'sitemap_changefreq',
            'is_active',
            'created_at',
            'updated_at',
        ])
            ->where('context', $context);

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        // Indexability filters (sold/expired, published/scheduled) only when building sitemap (activeOnly=true).
        // When activeOnly=false (e.g. SEO Monitor), return all seo_meta so callers can classify indexable/noindex/sold_expired.
        if ($activeOnly) {
            $this->applyPublicationFilter($query, $context);
        }

        return $query->orderBy('sitemap_priority', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn($eloquent) => $this->toDomain($eloquent))
            ->toArray();
    }

    public function findAllForSitemapByLocale(string $context, string $locale, bool $activeOnly = true): array
    {
        $query = EloquentSeoMeta::select([
            'id',
            'model_id',
            'model_type',
            'context',
            'locale',
            'slug',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'canonical',
            'robots',
            'hreflang',
            'og',
            'twitter',
            'structured_data',
            'schema_type',
            'sitemap_priority',
            'sitemap_changefreq',
            'is_active',
            'created_at',
            'updated_at',
        ])
            ->where('context', $context);

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        $defaultLocale = (string) config('seo.default_locale');
        // Explicit locale rows always win. Legacy host contexts can derive alternate URLs
        // from their configured content translations if no record for the locale exists.
        if ($locale !== $defaultLocale && in_array($context, (array) config('seo.legacy_sitemap_translation_contexts', []), true)) {
            $source = config("seo.translation_sources.{$context}");
            $query->where(function ($q) use ($locale, $defaultLocale, $source) {
                $q->where('locale', $locale);
                if (is_array($source) && \Illuminate\Support\Facades\Schema::hasTable($source['table'])) {
                    $q->orWhere(function ($fallback) use ($locale, $defaultLocale, $source) {
                        $fallback->where('locale', $defaultLocale)
                            ->whereExists(function ($sub) use ($source, $locale) {
                                $sub->selectRaw('1')->from($source['table'])
                                    ->whereColumn($source['table'] . '.' . $source['fk'], 'seo_meta.model_id')
                                    ->where($source['table'] . '.locale', $locale);
                            })->whereNotExists(function ($sub) use ($locale) {
                                $sub->selectRaw('1')->from('seo_meta as translated')
                                    ->whereColumn('translated.model_id', 'seo_meta.model_id')
                                    ->whereColumn('translated.model_type', 'seo_meta.model_type')
                                    ->where('translated.locale', $locale);
                            });
                    });
                }
            });
        } else {
            $query->where('locale', $locale);
        }

        // Apply indexability filters
        if ($activeOnly) {
            $this->applyPublicationFilter($query, $context);
        }

        return $query->orderBy('sitemap_priority', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn($eloquent) => $this->toDomain($eloquent))
            ->toArray();
    }

    private function applyPublicationFilter($query, string $context): void
    {
        $source = config("seo.publication_sources.{$context}");
        if (!is_array($source)) { return; }
        if (!\Illuminate\Support\Facades\Schema::hasTable($source['table'])) {
            $query->whereRaw('1 = 0');
            return;
        }
        $query->whereExists(function ($sub) use ($source) {
            $table = $source['table'];
            $sub->selectRaw('1')->from($table)
                ->whereColumn($table . '.' . ($source['key'] ?? 'id'), 'seo_meta.model_id');
            if (isset($source['status'])) {
                $sub->where($table . '.' . $source['status'], $source['published_value'] ?? 'published');
            }
            if (isset($source['published_at'])) {
                $sub->whereNotNull($table . '.' . $source['published_at'])
                    ->where($table . '.' . $source['published_at'], '<=', now());
            }
            if (isset($source['scheduled_at'])) {
                $column = $table . '.' . $source['scheduled_at'];
                $sub->where(fn ($q) => $q->whereNull($column)->orWhere($column, '<=', now()));
            }
            if (isset($source['deleted_at'])) {
                $sub->whereNull($table . '.' . $source['deleted_at']);
            }
        });
    }

    private function toDomain(EloquentSeoMeta $eloquent): SeoMeta
    {
        $context = SeoContextType::tryFrom((string) $eloquent->context) ?? SeoContextType::fromString('page');

        $seoMeta = new SeoMeta(
            $eloquent->id,
            $eloquent->model_id,
            $eloquent->model_type,
            $context,
            $eloquent->slug,
            $eloquent->locale ?? 'fa'
        );

        if ($eloquent->meta_title !== null) {
            $seoMeta->setMetaTitle(new MetaTitle($eloquent->meta_title));
        }

        if ($eloquent->meta_description !== null) {
            $seoMeta->setMetaDescription(new MetaDescription($eloquent->meta_description));
        }

        if ($eloquent->canonical !== null && trim((string) $eloquent->canonical) !== '') {
            try {
                $seoMeta->setCanonical(new CanonicalUrl((string) $eloquent->canonical));
            } catch (\InvalidArgumentException) {
                // Skip malformed legacy canonical values during hydration so audits/renders stay resilient
            }
        }

        $seoMeta->setMetaKeywords($eloquent->meta_keywords ?? []);
        $seoMeta->setRobots($eloquent->robots);
        $seoMeta->setHreflang($eloquent->hreflang ?? []);
        $seoMeta->setOg($eloquent->og ?? []);
        $seoMeta->setTwitter($eloquent->twitter ?? []);
        $seoMeta->setStructuredData($eloquent->structured_data ?? []);
        $seoMeta->setSchemaType($eloquent->schema_type);
        $seoMeta->setSitemapPriority((float) $eloquent->sitemap_priority);
        $seoMeta->setSitemapChangefreq($eloquent->sitemap_changefreq);
        $seoMeta->setIsActive($eloquent->is_active);

        if ($eloquent->created_at !== null && $eloquent->updated_at !== null) {
            $seoMeta->restoreTimestamps(\DateTimeImmutable::createFromInterface($eloquent->created_at), \DateTimeImmutable::createFromInterface($eloquent->updated_at));
        }
        return $seoMeta;
    }
}

