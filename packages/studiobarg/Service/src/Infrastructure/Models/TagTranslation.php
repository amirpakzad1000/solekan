<?php

declare(strict_types=1);

namespace Studiobarg\Service\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eloquent model for tag_translations table.
 * Stores localized name, slug, description, and SEO fields per locale.
 */
class TagTranslation extends Model
{
    protected $table = 'tag_translations';

    public $timestamps = true;

    protected $fillable = [
        'tag_id',
        'locale',
        'name',
        'slug',
        'description',
        'seo_title',
        'seo_description',
        'translation_status',
        'translation_provider',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }
}

