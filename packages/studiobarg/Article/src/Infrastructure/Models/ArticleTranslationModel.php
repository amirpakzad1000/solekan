<?php


namespace Studiobarg\Article\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Studiobarg\Article\Infrastructure\Database\Factories\ArticleTranslationFactory;
use Studiobarg\Seo\Infrastructure\Traits\HasSeo;
use Studiobarg\Slug\Infrastructure\Traits\HasSlug;

class ArticleTranslationModel extends Model
{
    use HasFactory,HasSeo,HasUuids,HasSlug;

    protected static function newFactory(): ArticleTranslationFactory
    {
        return ArticleTranslationFactory::new();
    }

    protected $table = 'article_translations';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'article_id',
        'locale',
        'title',
        'body_html',
        'body_delta',
        'excerpt',
        'short_description',
        'translation_status',
        'translation_provider',
    ];

    protected $casts = [
        'body_delta' => 'array',
    ];

    protected $attributes = [
        'translation_status' => 'ready',
        'translation_provider' => 'manual',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function article(): BelongsTo
    {
        return $this->belongsTo(ArticleModel::class, 'article_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeForLocale($query, string $locale)
    {
        return $query->where('locale', $locale);
    }

    public function scopeReady($query)
    {
        return $query->where('translation_status', 'ready');
    }

    public function scopeNeedsReview($query)
    {
        return $query->where('translation_status', 'needs_review');
    }
}
