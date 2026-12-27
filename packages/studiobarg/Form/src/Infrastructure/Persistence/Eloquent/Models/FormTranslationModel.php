<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormTranslationModel extends Model
{
    use HasUlids;

    protected $table = 'form_translations';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'form_id',
        'locale',
        'name',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
    ];

    protected static function booted(): void
    {
        $invalidate = static fn () => app(\Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface::class)->flush();
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(EloquentForm::class, 'form_id');
    }
}
