<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class TeamMemberExperienceDTO
{
    public function __construct(
        public string $id,
        public string $company,
        public string $role,
        public string $companyFa,
        public string $companyEn,
        public string $roleFa,
        public string $roleEn,
        public ?string $periodLabel = null,
        public int $sortOrder = 0,
    ) {}
}
