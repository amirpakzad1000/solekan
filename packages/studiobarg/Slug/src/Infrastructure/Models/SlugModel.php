<?php
// Studiobarg/Slug/Infrastructure/Models/SlugModel.php

declare(strict_types=1);

namespace Studiobarg\Slug\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class SlugModel extends Model
{
    use HasUuids; // این خط اضافه شود

    protected $table = 'slugs';
    protected $keyType = 'string'; // این خط اضافه شود
    public $incrementing = false;  // این خط اضافه شود
    protected $fillable   = [
        'model_type',
        'model_id',
        'slug',
        'locale',
        'status',
    ];

    public function histories(): HasMany
    {
        return $this->hasMany(SlugHistoryModel::class, 'slug_id');
    }
}
