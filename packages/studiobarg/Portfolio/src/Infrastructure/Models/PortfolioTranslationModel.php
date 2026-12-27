<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioTranslationModel extends Model
{
    use HasUuids;

    protected $table = 'portfolio_translations';

    protected $fillable = [
        'portfolio_id',
        'locale',
        'title',
        'client_name',
        'description',
        'meta_title',
        'meta_description',
    ];

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(PortfolioModel::class, 'portfolio_id');
    }
}
