<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as FoundationAuthUser;

/**
 * Eloquent Model: FormSubmission
 * 
 * Infrastructure-level Eloquent model for FormSubmission persistence.
 */
class EloquentFormSubmission extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'form_submissions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'form_id',
        'user_id',
        'data',
        'ip_address',
        'user_agent',
        'locale',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /**
     * Get the form that owns the submission.
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(EloquentForm::class, 'form_id');
    }

    /**
     * Get the user that made the submission without hard-coupling to UserModel.
     */
    public function user(): BelongsTo
    {
        $userModel = config('auth.providers.users.model');
        $related = is_string($userModel) && class_exists($userModel)
            ? $userModel
            : FoundationAuthUser::class;

        return $this->belongsTo($related, 'user_id');
    }

    /**
     * Mark the submission as read.
     */
    public function markAsRead(): void
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    /**
     * Mark the submission as unread.
     */
    public function markAsUnread(): void
    {
        $this->update([
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    /**
     * Get a specific field value from the submission data.
     */
    public function getFieldValue(string $fieldName): mixed
    {
        return $this->data[$fieldName] ?? null;
    }

    /**
     * Get formatted submission data for display.
     */
    public function getFormattedData(): array
    {
        $formattedData = [];
        $baseLocale = (string) config('form.base_locale', 'en');
        $locale = (string) ($this->locale ?? $baseLocale);
        if ($locale !== $baseLocale) {
            $this->loadMissing('form.activeFields.translations');
        }
        $activeFields = $this->form?->activeFields ?? [];

        foreach ($activeFields as $field) {
            if ($field->type === 'password') {
                continue;
            }
            $value = $this->getFieldValue($field->name);
            
            // Format the value based on field type
            switch ($field->type) {
                case 'file':
                case 'image':
                    $value = $value ? basename($value) : null;
                    break;
                case 'checkbox':
                    $value = is_array($value) ? $value : ($value ? __('form::form.yes') : __('form::form.no'));
                    break;
                case 'date':
                    $value = $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
                    break;
                case 'datetime-local':
                    $value = $value ? \Carbon\Carbon::parse($value)->format('Y-m-d H:i') : null;
                    break;
            }
            
            $formattedData[$field->getLabelForLocale($locale)] = $value;
        }
        
        // Optional server-resolved context snapshot (kept in the original JSON data column).
        $context = $this->data['_submission_context'] ?? null;
        if (is_array($context) && is_array($context['summary'] ?? null)) {
            foreach ($context['summary'] as $label => $value) {
                if (is_string($label) && is_string($value)) {
                    $key = $label;
                    // Do not overwrite a normal form field which happens to use the same label.
                    while (array_key_exists($key, $formattedData)) {
                        $key .= ' (' . __('form::form.selection_context') . ')';
                    }
                    $formattedData[$key] = $value;
                }
            }
        }

        return $formattedData;
    }

    public function getDisplayData(): array
    {
        $data = $this->data ?? [];
        foreach ($this->form?->fields ?? [] as $field) {
            if ($field->type === 'password') {
                unset($data[$field->name]);
            }
        }

        return $data;
    }

    /**
     * Scope a query to only include read submissions.
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope a query to only include unread submissions.
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope a query to filter by form.
     */
    public function scopeForForm($query, $formId)
    {
        return $query->where('form_id', $formId);
    }
}
