<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Studiobarg\Form\Domain\Entities\FormField;
use Studiobarg\Form\Domain\Repositories\FormFieldRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Maps\FormFieldMap;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormField;

/**
 * Eloquent FormField Repository
 * 
 * Implementation of FormFieldRepositoryInterface using Eloquent ORM.
 */
class EloquentFormFieldRepository implements FormFieldRepositoryInterface
{
    public function findById(string $id): ?FormField
    {
        $model = EloquentFormField::find($id);
        return $model ? FormFieldMap::toDomain($model) : null;
    }

    public function findByFormId(string $formId): Collection
    {
        return EloquentFormField::where('form_id', $formId)
            ->orderBy('order')
            ->get()
            ->map(fn($model) => FormFieldMap::toDomain($model));
    }

    public function findActiveByFormId(string $formId): Collection
    {
        return EloquentFormField::where('form_id', $formId)
            ->where('is_active', true)
            ->orderBy('order')
            ->get()
            ->map(fn($model) => FormFieldMap::toDomain($model));
    }

    public function create(array $data): FormField
    {
        // Set order if not provided
        if (!isset($data['order'])) {
            $maxOrder = EloquentFormField::where('form_id', $data['form_id'])->max('order') ?? 0;
            $data['order'] = $maxOrder + 1;
        }

        $model = EloquentFormField::create($data);
        return FormFieldMap::toDomain($model);
    }

    public function update(FormField $field, array $data): bool
    {
        $model = EloquentFormField::find($field->id);
        if (!$model) {
            return false;
        }

        return $model->update($data);
    }

    public function delete(FormField $field): bool
    {
        $model = EloquentFormField::find($field->id);
        if (!$model) {
            return false;
        }

        return $model->delete();
    }
}

