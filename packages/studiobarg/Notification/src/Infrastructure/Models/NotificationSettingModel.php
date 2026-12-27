<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class NotificationSettingModel extends Model
{
    use HasUuids;

    protected $table = 'notification_settings';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'user_id',
        'channel_preferences',
    ];

    protected $casts = [
        'channel_preferences' => 'array',
    ];
}
