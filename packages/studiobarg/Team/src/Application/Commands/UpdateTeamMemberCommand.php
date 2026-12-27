<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Commands;

final readonly class UpdateTeamMemberCommand
{
    /**
     * @param array<string, array<string, mixed>> $translations
     * @param array<string, mixed> $socialLinks
     * @param list<array<string, mixed>> $skills
     * @param list<array<string, mixed>> $experiences
     */
    public function __construct(
        public string $teamMemberId,
        public ?string $userId,
        public ?string $department,
        public int $experienceYears,
        public ?string $email,
        public ?string $phone,
        public array $socialLinks,
        public bool $isFeatured,
        public bool $isActive,
        public int $sortOrder,
        public array $translations,
        public array $skills = [],
        public array $experiences = [],
        public ?object $cardImage = null,
        public ?object $portraitImage = null,
    ) {}
}
