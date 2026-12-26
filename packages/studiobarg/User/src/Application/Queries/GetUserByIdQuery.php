<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Queries;

use Studiobarg\User\Domain\ValueObjects\UserId;

/**
 * Query: Get User By ID
 */
final class GetUserByIdQuery
{
    public function __construct(
        public readonly UserId $userId
    ) {
    }
}

