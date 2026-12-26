<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class EloquentSlugHistory extends Model
{
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $table = 'slug_history';

    protected $fillable = [
        'id',
        'seo_meta_id',
        'old_slug',
        'new_slug',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }

    public function seoMeta(): BelongsTo
    {
        return $this->belongsTo(EloquentSeoMeta::class, 'seo_meta_id');
    }
}

