<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Events;

final readonly class TeamMemberDeleted
{
    public function __construct(
        public string $teamMemberId,
        public bool $force = false,
    ) {}
}
