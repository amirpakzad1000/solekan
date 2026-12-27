<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Maps;

use Studiobarg\Form\Domain\Entities\FormField as DomainFormField;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;

/**
 * Mapper: FormField
 * 
 * Maps between Domain FormField entity and Eloquent FormField model.
 */
class FormFieldMap
{
    public static function toDomain(EloquentFormField $model): DomainFormField
    {
        $validation = null;
        if ($model->validation) {
            $validation = is_string($model->validation) 
                ? json_decode($model->validation, true) 
                : $model->validation;
        }

        return new DomainFormField(
            id: (string) $model->id,
            formId: (string) $model->form_id,
            name: $model->name,
            type: $model->type,
            label: $model->label,
            validation: $validation,
            options: $model->options,
            placeholder: $model->placeholder,
            helpText: $model->help_text,
            isRequired: $model->is_required,
            order: $model->order,
            isActive: $model->is_active,
            createdAt: $model->created_at,
            updatedAt: $model->updated_at,
        );
    }

    public static function toModel(DomainFormField $entity, ?EloquentFormField $model = null): EloquentFormField
    {
        $model ??= new EloquentFormField();
        
        $model->fill([
            'id' => $entity->id,
            'form_id' => $entity->formId,
            'name' => $entity->name,
            'type' => $entity->type,
            'label' => $entity->label,
            'validation' => $entity->validation ? json_encode($entity->validation) : null,
            'options' => $entity->options,
            'placeholder' => $entity->placeholder,
            'help_text' => $entity->helpText,
            'is_required' => $entity->isRequired,
            'order' => $entity->order,
            'is_active' => $entity->isActive,
        ]);

        if ($entity->createdAt) {
            $model->created_at = $entity->createdAt;
        }
        if ($entity->updatedAt) {
            $model->updated_at = $entity->updatedAt;
        }

        return $model;
    }
}

