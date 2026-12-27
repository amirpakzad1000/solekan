<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class NotificationMessageModel extends Model
{
    use HasUuids;

    protected $table = 'notification_messages';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'tracking_code',
        'recipient_id',
        'channel',
        'status',
        'title',
        'body',
        'data',
        'recipient_email',
        'recipient_mobile',
        'queued_at',
        'sent_at',
        'read_at',
        'failed_at',
        'failure_reason',
    ];

    protected $casts = [
        'data' => 'array',
        'queued_at' => 'datetime',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'failed_at' => 'datetime',
    ];
}
