<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Handlers;

use Studiobarg\Media\Application\Queries\ListMediaQuery;
use Studiobarg\Media\Infrastructure\Persistence\Queries\EloquentMediaQueryService;

/**
 * Query handler: delegates to the read-model query service.
 * Contains zero business logic — pure delegation.
 */
class ListMediaHandler
{
    public function __construct(
        private readonly EloquentMediaQueryService $queryService,
    ) {}

    /**
     * @return array{data: array, pagination: array}
     */
    public function handle(ListMediaQuery $query): array
    {
        return $this->queryService->listForGallery($query);
    }
}
