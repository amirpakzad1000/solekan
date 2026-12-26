<?php

declare(strict_types=1);

namespace Eventing\DeadLetter;

use Illuminate\Database\Eloquent\Model;

class DeadLetter extends Model
{
    protected $table = 'dead_letters';

    protected $fillable = [
        'event_id',
        'event_name',
        'payload',
        'error_message',
        'stack_trace',
        'failed_at',
    ];

    protected $casts = [
        'failed_at' => 'datetime',
    ];
}
