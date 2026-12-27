<?php

declare(strict_types=1);

namespace Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eloquent model for a single FAQ item (page + locale scoped).
 */
class PageFaqItemModel extends Model
{
    protected $table = 'page_faq_items';

    protected $fillable = [
        'page_id',
        'locale',
        'question',
        'answer',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(EloquentPage::class, 'page_id', 'id');
    }
}
