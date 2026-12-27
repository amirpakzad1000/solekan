<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Commands;

final readonly class DeleteTeamMemberCommand
{
    public function __construct(
        public string $teamMemberId,
    ) {}
}
