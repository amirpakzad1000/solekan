<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $id
 * @property string|null $seoable_type
 * @property string|null $seoable_id
 * @property string $type
 * @property string $severity
 * @property string $message
 * @property array $metadata
 * @property \Illuminate\Support\Carbon $detected_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read Model|null $seoable
 */
final class EloquentAlert extends Model
{
    protected $table = 'seo_monitor_alerts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'seoable_type',
        'seoable_id',
        'type',
        'severity',
        'message',
        'metadata',
        'detected_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'detected_at' => 'datetime',
    ];

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeForSeoable(Builder $query, string $type, string $id): Builder
    {
        return $query->where('seoable_type', $type)->where('seoable_id', $id);
    }
}
