<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Studiobarg\Form\Domain\Entities\Form;
use Studiobarg\Form\Domain\Repositories\FormRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Maps\FormMap;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Eloquent Form Repository
 * 
 * Implementation of FormRepositoryInterface using Eloquent ORM.
 */
class EloquentFormRepository implements FormRepositoryInterface
{
    public function findById(string $id): ?Form
    {
        $model = EloquentForm::find($id);
        return $model ? FormMap::toDomain($model) : null;
    }

    public function findBySlug(string $slug): ?Form
    {
        $model = EloquentForm::where('slug', $slug)->first();
        return $model ? FormMap::toDomain($model) : null;
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = EloquentForm::withCount(['fields', 'submissions'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // Convert paginated models to domain entities
        $items = $paginator->getCollection()->map(function ($model) {
            return FormMap::toDomain($model);
        });

        $paginator->setCollection($items);

        return $paginator;
    }

    public function create(array $data): Form
    {
        // Auto-generate slug if not provided
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        // Ensure slug is unique
        $originalSlug = $data['slug'];
        $counter = 1;
        while (EloquentForm::where('slug', $data['slug'])->exists()) {
            $data['slug'] = $originalSlug . '-' . $counter++;
        }

        $model = EloquentForm::create($data);
        return FormMap::toDomain($model);
    }

    public function update(Form $form, array $data): bool
    {
        $model = EloquentForm::find($form->id);
        if (!$model) {
            return false;
        }

        // Auto-generate slug if name changed
        if (isset($data['name']) && $data['name'] !== $model->name && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
            
            // Ensure slug is unique
            $originalSlug = $data['slug'];
            $counter = 1;
            while (EloquentForm::where('slug', $data['slug'])->where('id', '!=', $model->id)->exists()) {
                $data['slug'] = $originalSlug . '-' . $counter++;
            }
        }

        return $model->update($data);
    }

    public function delete(Form $form): bool
    {
        $model = EloquentForm::find($form->id);
        if (!$model) {
            return false;
        }

        return $model->delete();
    }

    public function all(): array
    {
        return EloquentForm::all()
            ->map(fn($model) => FormMap::toDomain($model))
            ->toArray();
    }
}

