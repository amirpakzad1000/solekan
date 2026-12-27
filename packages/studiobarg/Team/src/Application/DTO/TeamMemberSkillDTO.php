<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class TeamMemberSkillDTO
{
    public function __construct(
        public string $id,
        public string $title,
        public string $titleFa,
        public string $titleEn,
        public int $percentage,
        public int $sortOrder = 0,
    ) {}
}
