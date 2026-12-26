<?php

declare(strict_types=1);

namespace Studiobarg\Article\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class ArticleLiveEditModel extends Model
{
    use HasUuids;

    protected $table = 'article_live_edits';
    protected $fillable = ['article_id', 'locale', 'status', 'base_hash', 'snapshot', 'version', 'updated_by', 'submitted_at', 'review_note'];
    protected $casts = ['snapshot' => 'array', 'version' => 'integer', 'submitted_at' => 'datetime'];
}
