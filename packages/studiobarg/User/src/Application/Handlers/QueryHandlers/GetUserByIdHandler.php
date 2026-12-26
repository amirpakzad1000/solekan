<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Handlers\QueryHandlers;

use Studiobarg\User\Application\DTOs\UserDTO;
use Studiobarg\User\Application\Queries\GetUserByIdQuery;
use Studiobarg\User\Domain\Exceptions\UserNotFoundException;
use Studiobarg\User\Domain\Contracts\UserRepositoryInterface;

/**
 * Query Handler: Get User By ID
 */
final class GetUserByIdHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $repository
    ) {
    }

    public function handle(GetUserByIdQuery $query): ?UserDTO
    {
        $domainUser = $this->repository->findById($query->userId);

        if (!$domainUser) {
            return null;
        }

        return UserDTO::fromDomain($domainUser);
    }
}

