<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent Model: FormField
 * 
 * Infrastructure-level Eloquent model for FormField persistence.
 */
class EloquentFormField extends Model
{
    use HasFactory, HasUlids, ResolvesFormTranslation;

    protected $table = 'form_fields';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'form_id',
        'name',
        'type',
        'label',
        'validation',
        'conditions',
        'options',
        'placeholder',
        'help_text',
        'is_required',
        'order',
        'is_active',
    ];

    protected $casts = [
        'options' => 'array',
        'conditions' => 'array',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($field) {
            if ($field->form_id) {
                $event = new \Studiobarg\Form\Domain\Events\FormUpdated((string) $field->form_id);
                if (function_exists('app') && app()->bound(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)) {
                    app(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)->publish($event);
                } else {
                    event($event);
                }
            }
        });

        static::deleted(function ($field) {
            if ($field->form_id) {
                $event = new \Studiobarg\Form\Domain\Events\FormUpdated((string) $field->form_id);
                if (function_exists('app') && app()->bound(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)) {
                    app(\Studiobarg\Form\Domain\Ports\FormEventPublisherInterface::class)->publish($event);
                } else {
                    event($event);
                }
            }
        });
    }

    /**
     * Get the form that owns the field.
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(EloquentForm::class, 'form_id');
    }

    /**
     * Translations for form field (label, placeholder, help_text, options per locale).
     */
    public function translations(): HasMany
    {
        return $this->hasMany(\Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\FormFieldTranslationModel::class, 'form_field_id');
    }

    public function getLabelForLocale(string $locale): string
    {
        return (string) ($this->translationFor($locale)?->label ?? $this->label);
    }

    public function getPlaceholderForLocale(string $locale): ?string
    {
        return $this->translationFor($locale)?->placeholder ?? $this->placeholder;
    }

    public function getHelpTextForLocale(string $locale): ?string
    {
        return $this->translationFor($locale)?->help_text ?? $this->help_text;
    }

    public function getOptionsForLocale(string $locale): ?array
    {
        return $this->translationFor($locale)?->options ?? $this->options;
    }

    /**
     * Get validation rules for this field.
     */
    public function getValidationRules(): array
    {
        $rules = [];

        if ($this->is_required) {
            $rules[] = 'required';
        }

        // Add field-specific validation rules
        if ($this->validation) {
            $validationRules = is_string($this->validation) 
                ? json_decode($this->validation, true) 
                : $this->validation;
            
            if (is_array($validationRules)) {
                $rules = array_merge($rules, $validationRules);
            }
        }

        // Add type-specific validation
        switch ($this->type) {
            case 'email':
                $rules[] = 'email';
                break;
            case 'file':
                $rules[] = 'file';
                break;
            case 'number':
                $rules[] = 'numeric';
                break;
            case 'url':
                $rules[] = 'url';
                break;
            case 'tel':
                $rules[] = 'regex:/^[0-9\s\-\+\(\)]+$/';
                break;
            case 'mobile':
                // Iranian mobile number format: 09xxxxxxxxx (11 digits starting with 09)
                $rules[] = 'regex:/^09\d{9}$/';
                break;
        }

        return $rules;
    }

    /**
     * Get the field type options for select fields.
     */
    public function getFieldTypeOptions(): array
    {
        return config('form.field_types', [
            'text' => 'Text Input',
            'email' => 'Email Input',
            'textarea' => 'Textarea',
            'select' => 'Select Dropdown',
            'radio' => 'Radio Buttons',
            'checkbox' => 'Checkbox',
            'file' => 'File Upload',
            'number' => 'Number Input',
            'tel' => 'Telephone Input',
            'mobile' => 'Mobile Number (Iran)',
            'url' => 'URL Input',
            'date' => 'Date Input',
            'time' => 'Time Input',
            'datetime-local' => 'Date & Time Input',
            'password' => 'Password Input',
            'hidden' => 'Hidden Input',
        ]);
    }

    /**
     * Scope a query to only include active fields.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to order fields by order column.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }
}
