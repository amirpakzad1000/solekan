<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Events;

final readonly class TeamMemberCreated
{
    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public string $teamMemberId,
        public array $translations = [],
    ) {}
}
