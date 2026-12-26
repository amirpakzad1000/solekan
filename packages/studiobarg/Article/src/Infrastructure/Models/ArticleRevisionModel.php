<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ArticleRevisionModel extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $table = 'article_revisions';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'article_id',
        'locale',
        'snapshot',
        'change_summary',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(ArticleModel::class, 'article_id');
    }

    public function creator(): BelongsTo
    {
        $userModel = config('auth.providers.users.model', 'Studiobarg\User\Infrastructure\Persistence\Models\User');
        return $this->belongsTo($userModel, 'created_by');
    }
}
