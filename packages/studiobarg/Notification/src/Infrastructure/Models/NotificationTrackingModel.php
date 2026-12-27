<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class NotificationTrackingModel extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'notification_tracking_events';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'notification_id',
        'event_type',
        'target_url',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
