<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class TeamMemberDTO
{
    /**
     * @param array<string, string> $socialLinks
     * @param list<TeamMemberSkillDTO> $skills
     * @param list<TeamMemberExperienceDTO> $experiences
     * @param array<string, array<string, mixed>> $translations
     */
    public function __construct(
        public string $id,
        public ?string $userId,
        public string $slug,
        public string $name,
        public string $position,
        public ?string $department,
        public ?string $departmentLabel,
        public int $experienceYears,
        public ?string $email,
        public ?string $phone,
        public array $socialLinks,
        public ?string $shortBio,
        public ?string $bioTitle,
        public ?string $biography,
        public ?string $skillsHeading,
        public ?string $skillsSummary,
        public string $cardImageUrl,
        public string $portraitImageUrl,
        public bool $isFeatured,
        public bool $isActive,
        public int $sortOrder,
        public array $skills = [],
        public array $experiences = [],
        public array $translations = [],
    ) {}
}
