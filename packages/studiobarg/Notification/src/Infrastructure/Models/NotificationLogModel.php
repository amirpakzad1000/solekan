<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class NotificationLogModel extends Model
{
    use HasUuids;

    protected $table = 'notification_logs';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'notification_id',
        'provider_reference_id',
        'status',
        'error_message',
    ];
}
