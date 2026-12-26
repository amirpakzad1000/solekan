<?php

declare(strict_types=1);

namespace Studiobarg\Category\Infrastructure;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\Models\CategoryTranslationModel;

class EloquentCategory extends Model
{
    protected $table = 'categories';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'parent_id',
        'is_active',
        'type',
        'context',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslationModel::class, 'category_id');
    }

    /**
     * Backward-compatible accessor mapping legacy `context` to `type`.
     */
    public function getContextAttribute(): ?string
    {
        return $this->attributes['type'] ?? null;
    }

    /**
     * Backward-compatible mutator storing normalized `type`.
     */
    public function setContextAttribute(?string $value): void
    {
        $this->attributes['type'] = $value !== null ? Context::normalize($value) : null;
    }

    public function setTypeAttribute(?string $value): void
    {
        $this->attributes['type'] = $value !== null ? Context::normalize($value) : null;
    }

    public function getTitleAttribute(): ?string
    {
        $locale = app()->getLocale();
        if ($this->relationLoaded('translations')) {
            $trans = $this->translations->firstWhere('locale', $locale)
                ?? $this->translations->first();
            return $trans?->name;
        }

        return $this->translations()->where('locale', $locale)->value('name')
            ?? $this->translations()->value('name');
    }

    public function getNameAttribute(): ?string
    {
        return $this->getTitleAttribute();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', Context::normalize($type));
    }

    public function scopeByContext(Builder $query, string $context): Builder
    {
        return $this->scopeByType($query, $context);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }
}
