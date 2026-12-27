<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Events;

final readonly class TeamMemberRestored
{
    public function __construct(
        public string $teamMemberId,
    ) {}
}
