<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Events;

final readonly class TeamMemberUpdated
{
    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, array<string, mixed>> $oldTranslations
     */
    public function __construct(
        public string $teamMemberId,
        public array $translations = [],
        public array $oldTranslations = [],
    ) {}
}
