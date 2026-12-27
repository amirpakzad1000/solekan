<?php

declare(strict_types=1);

namespace Studiobarg\Form\Application\Handlers;

use InvalidArgumentException;
use Studiobarg\Form\Application\Queries\GetFormBySlugQuery;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Handler for GetFormBySlugQuery.
 */
class GetFormBySlugHandler
{
    public function __construct(
        private readonly FormCacheRepositoryInterface $cacheRepository
    ) {
    }

    public function handle(object $query): ?EloquentForm
    {
        if (! $query instanceof GetFormBySlugQuery) {
            throw new InvalidArgumentException('Expected instance of ' . GetFormBySlugQuery::class);
        }

        return $this->cacheRepository->getBySlug($query->slug, $query->locale);
    }
}
