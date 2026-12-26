<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Infrastructure\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

trait HasTags
{
    public function tags(): MorphToMany
    {
        return $this->morphToMany(TagModel::class, 'taggable', 'taggables', 'taggable_id', 'tag_id')->withTimestamps();
    }
}
