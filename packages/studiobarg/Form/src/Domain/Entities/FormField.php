<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Entities;

/**
 * Domain Entity: FormField
 * 
 * Pure domain representation of a Form Field.
 * No Eloquent dependencies.
 */
class FormField
{
    public function __construct(
        public readonly string $id,
        public readonly string $formId,
        public readonly string $name,
        public readonly string $type,
        public readonly string $label,
        public readonly ?array $validation = null,
        public readonly ?array $options = null,
        public readonly ?string $placeholder = null,
        public readonly ?string $helpText = null,
        public readonly bool $isRequired = false,
        public readonly int $order = 0,
        public readonly bool $isActive = true,
        public readonly ?\DateTimeInterface $createdAt = null,
        public readonly ?\DateTimeInterface $updatedAt = null,
    ) {
    }

    public function isRequired(): bool
    {
        return $this->isRequired;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'form_id' => $this->formId,
            'name' => $this->name,
            'type' => $this->type,
            'label' => $this->label,
            'validation' => $this->validation,
            'options' => $this->options,
            'placeholder' => $this->placeholder,
            'help_text' => $this->helpText,
            'is_required' => $this->isRequired,
            'order' => $this->order,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
}

