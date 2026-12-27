<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Studiobarg\Form\Domain\Entities\Form;

/**
 * Form Repository Interface
 * 
 * Defines the contract for form data access operations.
 */
interface FormRepositoryInterface
{
    public function findById(string $id): ?Form;
    public function findBySlug(string $slug): ?Form;
    public function paginate(int $perPage = 15): LengthAwarePaginator;
    public function create(array $data): Form;
    public function update(Form $form, array $data): bool;
    public function delete(Form $form): bool;
    public function all(): array;
}

