<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TagTranslationModel extends Model
{
    use HasUuids;

    protected $table = 'tag_translations';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tag_id',
        'locale',
        'name',
        'description',
        'seo_title',
        'seo_description',
        'translation_status',
        'translation_provider',
    ];

    public function tag(): BelongsTo
    {
        return $this->belongsTo(TagModel::class, 'tag_id');
    }
}