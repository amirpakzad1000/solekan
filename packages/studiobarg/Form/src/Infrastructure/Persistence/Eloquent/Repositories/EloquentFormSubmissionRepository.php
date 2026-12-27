<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Form\Domain\Entities\FormSubmission;
use Studiobarg\Form\Domain\Repositories\FormSubmissionRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Maps\FormSubmissionMap;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Eloquent FormSubmission Repository
 * 
 * Implementation of FormSubmissionRepositoryInterface using Eloquent ORM.
 */
class EloquentFormSubmissionRepository implements FormSubmissionRepositoryInterface
{
    public function findById(string $id): ?FormSubmission
    {
        $model = EloquentFormSubmission::find($id);
        return $model ? FormSubmissionMap::toDomain($model) : null;
    }

    public function findByFormId(string $formId, int $perPage = 15): LengthAwarePaginator
    {
        $paginator = EloquentFormSubmission::where('form_id', $formId)
            ->with('user')
            ->latest()
            ->paginate($perPage);

        // Convert paginated models to domain entities
        $items = $paginator->getCollection()->map(function ($model) {
            return FormSubmissionMap::toDomain($model);
        });

        $paginator->setCollection($items);

        return $paginator;
    }

    public function create(array $data): FormSubmission
    {
        $model = EloquentFormSubmission::create($data);
        return FormSubmissionMap::toDomain($model);
    }

    public function update(FormSubmission $submission, array $data): bool
    {
        $model = EloquentFormSubmission::find($submission->id);
        if (!$model) {
            return false;
        }

        return $model->update($data);
    }

    public function delete(FormSubmission $submission): bool
    {
        $model = EloquentFormSubmission::find($submission->id);
        if (!$model) {
            return false;
        }

        return $model->delete();
    }

    public function markAsRead(FormSubmission $submission): bool
    {
        $model = EloquentFormSubmission::find($submission->id);
        if (!$model) {
            return false;
        }

        return $model->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    public function markAsUnread(FormSubmission $submission): bool
    {
        $model = EloquentFormSubmission::find($submission->id);
        if (!$model) {
            return false;
        }

        return $model->update([
            'is_read' => false,
            'read_at' => null,
        ]);
    }
}

