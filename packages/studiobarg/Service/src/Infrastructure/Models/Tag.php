<?php

namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(ServiceModel::class, 'service_tag', 'tag_id', 'service_id');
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
        if ($locale === 'en' && \Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            $t = $this->relationLoaded('translations')
                ? $this->translations->firstWhere('locale', 'en')
                : $this->translations()->where('locale', 'en')->first();
            return $t && (string) $t->slug !== '' ? (string) $t->slug : null;
        }
        return (string) $this->slug;
    }

    /**
     * Get the name for a given locale.
     * FA: main table name. EN: only translation name, or null (strict, no Persian fallback).
     */
    public function getTitleForLocale(string $locale): ?string
    {
        if ($locale === 'en' && \Illuminate\Support\Facades\Schema::hasTable('tag_translations')) {
            $t = $this->relationLoaded('translations')
                ? $this->translations->firstWhere('locale', 'en')
                : $this->translations()->where('locale', 'en')->first();
            return $t && trim((string) $t->name) !== '' ? trim((string) $t->name) : null;
        }
        $name = trim((string) ($this->name ?? ''));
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


