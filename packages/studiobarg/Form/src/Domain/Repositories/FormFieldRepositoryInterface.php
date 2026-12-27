<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Studiobarg\Form\Domain\Entities\FormField;

/**
 * FormField Repository Interface
 * 
 * Defines the contract for form field data access operations.
 */
interface FormFieldRepositoryInterface
{
    public function findById(string $id): ?FormField;
    public function findByFormId(string $formId): Collection;
    public function findActiveByFormId(string $formId): Collection;
    public function create(array $data): FormField;
    public function update(FormField $field, array $data): bool;
    public function delete(FormField $field): bool;
}

