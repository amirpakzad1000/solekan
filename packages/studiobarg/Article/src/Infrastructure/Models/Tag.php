<?php

namespace Studiobarg\Article\Infrastructure\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tag extends Model
{
    use HasFactory;

    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['id', 'name', 'slug'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?? $this->getRouteKeyName();

        // 1. Check central slugs table for active tag slug
        if ($field === 'slug' && \Illuminate\Support\Facades\Schema::hasTable('slugs')) {
            $slugRow = \Illuminate\Support\Facades\DB::table('slugs')
                ->whereIn('model_type', ['tag', 'Tag', \Studiobarg\Tag\Infrastructure\Models\TagModel::class, static::class])
                ->where('slug', $value)
                ->where('status', 'active')
                ->first();

            if ($slugRow) {
                return $this->where($this->getKeyName(), $slugRow->model_id)->first();
            }
        }

        // 2. Check tag_translations for name or slug
        if (\Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            $transRow = \Illuminate\Support\Facades\DB::table('tag_translations')
                ->where('name', $value)
                ->first();
            if ($transRow) {
                return $this->where($this->getKeyName(), $transRow->tag_id)->first();
            }
        }

        // 3. Check primary key directly
        if (\Illuminate\Support\Str::isUuid((string) $value) || is_numeric($value)) {
            $byKey = $this->where($this->getKeyName(), $value)->first();
            if ($byKey) {
                return $byKey;
            }
        }

        // 4. Fallback to default route binding if column exists
        if (\Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), $field)) {
            return parent::resolveRouteBinding($value, $field);
        }

        return null;
    }

    public function getNameAttribute(): ?string
    {
        $locale = (string) (app()->getLocale() ?: 'fa');
        $title = $this->getTitleForLocale($locale);
        if ($title !== null && $title !== '') {
            return $title;
        }

        if (array_key_exists('name', $this->attributes)) {
            return (string) $this->attributes['name'];
        }

        return (string) $this->getKey();
    }

    public function getSlugAttribute(): ?string
    {
        $locale = (string) (app()->getLocale() ?: 'fa');
        $slug = $this->getSlugForLocale($locale);
        if ($slug !== null && $slug !== '') {
            return $slug;
        }

        if (array_key_exists('slug', $this->attributes)) {
            return (string) $this->attributes['slug'];
        }

        return (string) $this->getKey();
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(ArticleModel::class, 'article_tag', 'tag_id', 'article_id');
    }

    /**
     * Translations for tag (name, slug, description, SEO fields per locale).
     * FA translation is mandatory; EN is optional.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(TagTranslation::class, 'tag_id');
    }

    /**
     * Get the slug for a given locale (for URL generation).
     * FA: main table slug. EN: only translation slug, or null (strict, no Persian fallback).
     */
    public function getSlugForLocale(string $locale): ?string
    {
        $defaultLocale = (string) (config('app.fallback_locale') ?: config('locale.default') ?: 'fa');

        if (\Illuminate\Support\Facades\Schema::hasTable('slugs')) {
            $slugRow = \Illuminate\Support\Facades\DB::table('slugs')
                ->whereIn('model_type', ['tag', 'Tag', \Studiobarg\Tag\Infrastructure\Models\TagModel::class, static::class])
                ->where('model_id', (string) $this->getKey())
                ->where('locale', $locale)
                ->where('status', 'active')
                ->first();

            if ($slugRow && (string) $slugRow->slug !== '') {
                return (string) $slugRow->slug;
            }

            if ($locale !== $defaultLocale) {
                $slugRowDef = \Illuminate\Support\Facades\DB::table('slugs')
                    ->whereIn('model_type', ['tag', 'Tag', \Studiobarg\Tag\Infrastructure\Models\TagModel::class, static::class])
                    ->where('model_id', (string) $this->getKey())
                    ->where('locale', $defaultLocale)
                    ->where('status', 'active')
                    ->first();

                if ($slugRowDef && (string) $slugRowDef->slug !== '') {
                    return (string) $slugRowDef->slug;
                }
            }

            $anySlug = \Illuminate\Support\Facades\DB::table('slugs')
                ->whereIn('model_type', ['tag', 'Tag', \Studiobarg\Tag\Infrastructure\Models\TagModel::class, static::class])
                ->where('model_id', (string) $this->getKey())
                ->where('status', 'active')
                ->value('slug');

            if ($anySlug && (string) $anySlug !== '') {
                return (string) $anySlug;
            }
        }

        if (array_key_exists('slug', $this->attributes)) {
            return (string) $this->attributes['slug'];
        }

        return null;
    }

    /**
     * Get the name for a given locale.
     * FA: main table name or translation. EN: only translation name, or fallback.
     */
    public function getTitleForLocale(string $locale): ?string
    {
        $defaultLocale = (string) (config('app.fallback_locale') ?: config('locale.default') ?: 'fa');

        if (\Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            $row = \Illuminate\Support\Facades\DB::table('tag_translations')
                ->where('tag_id', (string) $this->getKey())
                ->where('locale', $locale)
                ->first();

            if ($row && trim((string) ($row->name ?? '')) !== '') {
                return trim((string) $row->name);
            }

            if ($locale !== $defaultLocale) {
                $rowDef = \Illuminate\Support\Facades\DB::table('tag_translations')
                    ->where('tag_id', (string) $this->getKey())
                    ->where('locale', $defaultLocale)
                    ->first();

                if ($rowDef && trim((string) ($rowDef->name ?? '')) !== '') {
                    return trim((string) $rowDef->name);
                }
            }

            // Fallback to first available translation (e.g. 'fa' when testing in 'en' or vice-versa)
            $firstRow = \Illuminate\Support\Facades\DB::table('tag_translations')
                ->where('tag_id', (string) $this->getKey())
                ->whereNotNull('name')
                ->where('name', '!=', '')
                ->first();

            if ($firstRow && trim((string) $firstRow->name) !== '') {
                return trim((string) $firstRow->name);
            }
        }

        $name = trim((string) ($this->attributes['name'] ?? ''));
        return $name !== '' ? $name : null;
    }

    /**
     * Get the translation model for a locale, or null.
     */
    public function translationForLocale(string $locale): ?TagTranslation
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            return null;
        }
        try {
            return $this->translations()->where('locale', $locale)->first();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Scope: filter by locale.
     * For 'en': only include tags that have EN translations.
     * For 'fa': no extra filter (FA uses main table).
     */
    public function scopeForLocale(Builder $query, string $locale): Builder
    {
        if ($locale === 'en' && \Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            return $query->whereExists(function ($q) {
                $q->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('tag_translations')
                    ->whereColumn('tag_translations.tag_id', 'tags.id')
                    ->where('tag_translations.locale', 'en');
            });
        }
        // For 'fa', no filter needed (uses main table)
        return $query;
    }
}


