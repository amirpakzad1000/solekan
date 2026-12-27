<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Persistence\Eloquent\Maps;

use Studiobarg\Form\Domain\Entities\FormSubmission as DomainFormSubmission;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentFormSubmission;

/**
 * Mapper: FormSubmission
 * 
 * Maps between Domain FormSubmission entity and Eloquent FormSubmission model.
 */
class FormSubmissionMap
{
    public static function toDomain(EloquentFormSubmission $model): DomainFormSubmission
    {
        return new DomainFormSubmission(
            id: (string) $model->id,
            formId: (string) $model->form_id,
            userId: $model->user_id ? (string) $model->user_id : null,
            data: $model->data ?? [],
            ipAddress: $model->ip_address,
            userAgent: $model->user_agent,
            isRead: $model->is_read,
            readAt: $model->read_at,
            createdAt: $model->created_at,
            updatedAt: $model->updated_at,
        );
    }

    public static function toModel(DomainFormSubmission $entity, ?EloquentFormSubmission $model = null): EloquentFormSubmission
    {
        $model ??= new EloquentFormSubmission();
        
        $model->fill([
            'id' => $entity->id,
            'form_id' => $entity->formId,
            'user_id' => $entity->userId,
            'data' => $entity->data,
            'ip_address' => $entity->ipAddress,
            'user_agent' => $entity->userAgent,
            'is_read' => $entity->isRead,
            'read_at' => $entity->readAt,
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

