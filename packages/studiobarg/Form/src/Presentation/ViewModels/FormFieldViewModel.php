<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\ViewModels;

use Studiobarg\Form\Domain\Services\FormOptionNormalizer;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;

/**
 * Presentation ViewModel for a single dynamic Form Field.
 * Encapsulates label translation, options normalization, old input retention,
 * responsive grid column classes, and logic-less conditional attributes.
 */
class FormFieldViewModel
{
    /**
     * @var array<string, string>|null
     */
    private ?array $normalizedOptions = null;

    public function __construct(
        public readonly EloquentFormField $field,
        public readonly string $locale = 'fa',
        public readonly int $index = 0,
        public readonly int $totalFields = 1
    ) {
    }

    public function id(): string
    {
        return 'field_' . $this->field->id;
    }

    public function name(): string
    {
        return (string) $this->field->name;
    }

    public function type(): string
    {
        return (string) $this->field->type;
    }

    public function label(): string
    {
        return $this->field->getLabelForLocale($this->locale);
    }

    public function placeholder(): string
    {
        return $this->field->getPlaceholderForLocale($this->locale) ?? $this->label();
    }

    public function helpText(): ?string
    {
        return $this->field->getHelpTextForLocale($this->locale);
    }

    public function isRequired(): bool
    {
        return (bool) $this->field->is_required;
    }

    /**
     * Preserves old user input on validation errors or falls back to default.
     */
    public function value(mixed $default = null): mixed
    {
        if ($this->type() === 'password') {
            return '';
        }

        $value = old($this->name(), $default ?? request($this->name()));
        if (is_array($value)) {
            return $this->type() === 'checkbox'
                ? array_values(array_filter($value, 'is_scalar'))
                : $default;
        }

        return is_scalar($value) ? $value : $default;
    }

    /**
     * Determines whether this field represents a file upload.
     */
    public function isFile(): bool
    {
        return in_array($this->type(), ['file', 'image'], true);
    }

    public function isSelect(): bool
    {
        return $this->type() === 'select';
    }

    public function isTextarea(): bool
    {
        return $this->type() === 'textarea';
    }

    public function isCheckbox(): bool
    {
        return $this->type() === 'checkbox';
    }

    public function isRadio(): bool
    {
        return $this->type() === 'radio';
    }

    public function isHidden(): bool
    {
        return $this->type() === 'hidden';
    }

    /**
     * Responsive layout column class: single row for first 3 inputs, full width for textareas.
     */
    public function columnClass(): string
    {
        if ($this->isTextarea()) {
            return 'col-12';
        }

        return $this->index < 3 ? 'col-md-4' : 'col-12';
    }

    /**
     * Allowed MIME extensions for file input accept attribute.
     */
    public function fileAccept(): string
    {
        $types = config('form.uploads.allowed_mimes')
            ?? config('form.file_upload.allowed_types', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'txt']);

        return '.' . implode(',.', (array) $types);
    }

    /**
     * Standard data-show-if attribute formatted as "field_slug:value" for generic UI kit condition toggling.
     */
    public function showIfAttribute(): ?string
    {
        $conditions = $this->field->conditions;
        if (! is_array($conditions) || empty($conditions['visible_when'])) {
            return null;
        }

        $visibleWhen = $conditions['visible_when'];
        $rules = $visibleWhen['all'] ?? $visibleWhen['any'] ?? null;

        if (is_array($rules) && ! empty($rules[0]['field'])) {
            $targetField = $rules[0]['field'];
            $targetValue = $rules[0]['value'] ?? '';
            return "{$targetField}:{$targetValue}";
        }

        return null;
    }

    /**
     * Full JSON conditions payload for sophisticated dynamic front evaluators.
     */
    public function conditionsJson(): string
    {
        return json_encode($this->field->conditions ?? (object) [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    }

    /**
     * Normalized options array [value => label] for select, radio, and checkboxes.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        if ($this->normalizedOptions !== null) {
            return $this->normalizedOptions;
        }

        $this->normalizedOptions = FormOptionNormalizer::normalize(
            $this->field->getOptionsForLocale($this->locale)
        );

        return $this->normalizedOptions;
    }
}

