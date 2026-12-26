<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

final class TagModel extends Model
{
    use HasUuids;

    protected $table = 'tags';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['id'];

    public function translations(): HasMany
    {
        return $this->hasMany(TagTranslationModel::class, 'tag_id');
    }

    /**
     * Generic polymorphic relation to any registered taggable model class.
     */
    public function taggables(string $relatedClass): MorphToMany
    {
        return $this->morphedByMany($relatedClass, 'taggable', 'taggables', 'tag_id', 'taggable_id');
    }
}
