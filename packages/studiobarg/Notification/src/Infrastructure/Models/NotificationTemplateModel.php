<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class NotificationTemplateModel extends Model
{
    use HasUuids;

    protected $table = 'notification_templates';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'code',
        'channel',
        'title_template',
        'body_template',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
