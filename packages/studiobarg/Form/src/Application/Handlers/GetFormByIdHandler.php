<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Queries\GetFormByIdQuery;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Handler for GetFormByIdQuery.
 */
class GetFormByIdHandler
{
    public function __construct(
        private readonly FormCacheRepositoryInterface $cacheRepository
    ) {
    }

    public function handle(object $query): ?EloquentForm
    {
        if (! $query instanceof GetFormByIdQuery) {
            throw new InvalidArgumentException('Expected instance of ' . GetFormByIdQuery::class);
        }

        return $this->cacheRepository->getById($query->id);
    }
}
