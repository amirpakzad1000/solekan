<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioSectionTranslationModel extends Model
{
    use HasUuids;

    protected $table = 'portfolio_section_translations';

    protected $fillable = [
        'section_id',
        'locale',
        'title',
        'content',
        'description',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(PortfolioSectionModel::class, 'section_id');
    }
}
