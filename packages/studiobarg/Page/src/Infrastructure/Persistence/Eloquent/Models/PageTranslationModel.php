<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eloquent model for page_translations table.
 * Stores localized title, slug, body_html and optional SEO per locale.
 * Used by BackfillPageTranslationsCommand and Seo module.
 */
class PageTranslationModel extends Model
{
    protected $table = 'page_translations';

    protected $fillable = [
        'page_id',
        'locale',
        'title',
        'body_html',
        'seo_title',
        'seo_description',
        'translation_status',
        'translation_provider',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(EloquentPage::class, 'page_id');
    }
}
