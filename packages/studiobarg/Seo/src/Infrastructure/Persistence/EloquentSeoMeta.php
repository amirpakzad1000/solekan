<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

final class EloquentSeoMeta extends Model
{
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $table = 'seo_meta';

    protected $fillable = [
        'id',
        'model_id',
        'model_type',
        'context',
        'slug',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'locale',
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
    ];

    protected $casts = [
        'meta_keywords' => 'array',
        'hreflang' => 'array',
        'og' => 'array',
        'twitter' => 'array',
        'structured_data' => 'array',
        'sitemap_priority' => 'float',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => \Studiobarg\Seo\Infrastructure\Services\SeoCacheNamespace::invalidate());
        static::deleted(fn () => \Studiobarg\Seo\Infrastructure\Services\SeoCacheNamespace::invalidate());
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo('model', 'model_type', 'model_id');
    }
}

