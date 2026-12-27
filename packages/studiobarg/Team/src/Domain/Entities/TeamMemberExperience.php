<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Entities;

final readonly class TeamMemberExperience
{
    public function __construct(
        public string $id,
        public string $companyFa,
        public string $companyEn,
        public string $roleFa,
        public string $roleEn,
        public ?string $periodLabel = null,
        public int $sortOrder = 0,
    ) {}

    public function companyForLocale(string $locale): string
    {
        return $locale === 'fa'
            ? ($this->companyFa !== '' ? $this->companyFa : $this->companyEn)
            : ($this->companyEn !== '' ? $this->companyEn : $this->companyFa);
    }

    public function roleForLocale(string $locale): string
    {
        return $locale === 'fa'
            ? ($this->roleFa !== '' ? $this->roleFa : $this->roleEn)
            : ($this->roleEn !== '' ? $this->roleEn : $this->roleFa);
    }
}
