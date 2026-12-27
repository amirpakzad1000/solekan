<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Eloquent Model: Form
 * 
 * Infrastructure-level Eloquent model for Form persistence.
 */
class EloquentForm extends Model
{
    use HasFactory, HasUlids, ResolvesFormTranslation;

    protected $table = 'forms';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'slug',
        'settings',
        'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Translations for form (name, settings per locale).
     */
    public function translations(): HasMany
    {
        return $this->hasMany(\Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormTranslationModel::class, 'form_id');
    }

    /**
     * Get the form fields for the form.
     */
    public function fields(): HasMany
    {
        return $this->hasMany(EloquentFormField::class, 'form_id')->orderBy('order');
    }

    /**
     * Get the form submissions for the form.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(EloquentFormSubmission::class, 'form_id');
    }

    /**
     * Get active form fields for the form.
     */
    public function activeFields(): HasMany
    {
        return $this->hasMany(EloquentFormField::class, 'form_id')->where('is_active', true)->orderBy('order');
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($form) {
            if (empty($form->slug)) {
                $form->slug = Str::slug($form->name);
            }
        });

        static::updating(function ($form) {
            if ($form->isDirty('name') && empty($form->slug)) {
                $form->slug = Str::slug($form->name);
            }
        });

        static::saved(function ($form) {
            $event = new \Studiobarg\Form\Domain\Events\FormUpdated((string) $form->id, (string) $form->slug);
            if (function_exists('app') && app()->bound(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)) {
                app(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)->publish($event);
            } else {
                event($event);
            }
        });

        static::deleted(function ($form) {
            $event = new \Studiobarg\Form\Domain\Events\FormUpdated((string) $form->id, (string) $form->slug);
            if (function_exists('app') && app()->bound(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)) {
                app(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)->publish($event);
            } else {
                event($event);
            }
        });
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Resolve route binding by route key (slug) with primary-key fallback.
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        if ($field !== null) {
            return $this->where($field, $value)->first();
        }

        return $this->where($this->getRouteKeyName(), $value)->first()
            ?? $this->whereKey($value)->first();
    }

    public function getNameForLocale(string $locale): string
    {
        return (string) ($this->translationFor($locale)?->name ?? $this->name);
    }

    public function getSettingsForLocale(string $locale): array
    {
        return array_replace($this->settings ?? [], $this->translationFor($locale)?->settings ?? []);
    }
}
