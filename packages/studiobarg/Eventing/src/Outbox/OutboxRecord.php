<?php

declare(strict_types=1);

namespace Eventing\Outbox;

use Illuminate\Database\Eloquent\Model;

class OutboxRecord extends Model
{
    protected $table = 'outbox_records';

    protected $fillable = [
        'event_name',
        'version',
        'payload',
        'occurred_at',
        'processing_at',
        'published_at',
        'failed_at',
        'fail_reason',
        'created_at',
        'updated_at',
        'stack_trace',
        'status',
        'attempts',
        'available_at',
    ];

    protected $casts = [
        'attempts'      => 'integer',
        'occurred_at'   => 'datetime',
        'processing_at' => 'datetime',
        'published_at'  => 'datetime',
        'failed_at'     => 'datetime',
        'available_at'  => 'datetime',
    ];
}
