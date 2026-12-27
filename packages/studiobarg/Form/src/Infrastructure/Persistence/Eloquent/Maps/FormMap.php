<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Maps;

use Studiobarg\Form\Domain\Entities\Form as DomainForm;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Mapper: Form
 * 
 * Maps between Domain Form entity and Eloquent Form model.
 */
class FormMap
{
    public static function toDomain(EloquentForm $model): DomainForm
    {
        return new DomainForm(
            id: (string) $model->id,
            name: $model->name,
            slug: $model->slug,
            settings: $model->settings ?? [],
            isActive: $model->is_active,
            createdAt: $model->created_at,
            updatedAt: $model->updated_at,
        );
    }

    public static function toModel(DomainForm $entity, ?EloquentForm $model = null): EloquentForm
    {
        $model ??= new EloquentForm();
        
        $model->fill([
            'id' => $entity->id,
            'name' => $entity->name,
            'slug' => $entity->slug,
            'settings' => $entity->settings,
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

