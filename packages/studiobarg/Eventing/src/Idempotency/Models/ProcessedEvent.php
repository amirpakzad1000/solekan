<?php

declare(strict_types=1);

namespace Eventing\Idempotency\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessedEvent extends Model
{
    protected $table = 'processed_events';

    protected $fillable = [
        'event_id',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public $timestamps = true; // created_at + updated_at
}
