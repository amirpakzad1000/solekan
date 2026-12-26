<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Handlers;

use Studiobarg\Media\Application\Queries\GetMediaQuery;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

class GetMediaHandler
{
    public function __construct(
        private readonly MediaRepositoryInterface $repository,
    ) {}

    public function handle(GetMediaQuery $query): ?MediaDTO
    {
        return $this->repository->findById($query->mediaId);
    }
}
