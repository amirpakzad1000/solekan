<?php
// Studiobarg/Slug/Infrastructure/Models/SlugHistoryModel.php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SlugHistoryModel extends Model
{
    use HasUuids; // این خط اضافه شود

    protected $keyType = 'string'; // این خط اضافه شود
    public $incrementing = false;  // این خط اضافه شود
    protected $table    = 'slug_histories';
    protected $fillable = ['slug_id', 'old_slug', 'new_slug', 'old_path', 'new_path', 'locale', 'model_type', 'model_id'];

    public function slug(): BelongsTo
    {
        return $this->belongsTo(SlugModel::class, 'slug_id');
    }
}
