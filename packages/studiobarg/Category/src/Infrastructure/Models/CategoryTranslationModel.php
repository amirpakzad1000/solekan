<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Studiobarg\Category\Infrastructure\EloquentCategory;

final class CategoryTranslationModel extends Model
{
    use HasUuids;

    protected $table = 'category_translations';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'category_id',
        'locale',
        'name',
        'description',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(EloquentCategory::class, 'category_id');
    }
}
