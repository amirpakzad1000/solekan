<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Form\Domain\Entities\FormSubmission;

/**
 * FormSubmission Repository Interface
 * 
 * Defines the contract for form submission data access operations.
 */
interface FormSubmissionRepositoryInterface
{
    public function findById(string $id): ?FormSubmission;
    public function findByFormId(string $formId, int $perPage = 15): LengthAwarePaginator;
    public function create(array $data): FormSubmission;
    public function update(FormSubmission $submission, array $data): bool;
    public function delete(FormSubmission $submission): bool;
    public function markAsRead(FormSubmission $submission): bool;
    public function markAsUnread(FormSubmission $submission): bool;
}

