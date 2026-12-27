<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Entities;

final readonly class TeamMemberTranslation
{
    public function __construct(
        public string $locale,
        public string $name,
        public string $position,
        public ?string $departmentLabel = null,
        public ?string $shortBio = null,
        public ?string $bioTitle = null,
        public ?string $biography = null,
        public ?string $skillsHeading = null,
        public ?string $skillsSummary = null,
    ) {}
}
