<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormFieldTranslationModel extends Model
{
    use HasUlids;

    protected $table = 'form_field_translations';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'form_field_id',
        'locale',
        'label',
        'placeholder',
        'help_text',
        'options',
    ];

    protected $casts = [
        'options' => 'array',
    ];

    protected static function booted(): void
    {
        $invalidate = static fn () => app(\Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface::class)->flush();
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function formField(): BelongsTo
    {
        return $this->belongsTo(EloquentFormField::class, 'form_field_id');
    }
}
