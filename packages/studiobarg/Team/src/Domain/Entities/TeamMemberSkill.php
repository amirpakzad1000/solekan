<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Entities;

use Studiobarg\Team\Domain\ValueObjects\SkillPercentage;

final readonly class TeamMemberSkill
{
    public SkillPercentage $percentage;

    public function __construct(
        public string $id,
        public string $titleFa,
        public string $titleEn,
        int|SkillPercentage $percentage,
        public int $sortOrder = 0,
    ) {
        $this->percentage = $percentage instanceof SkillPercentage
            ? $percentage
            : new SkillPercentage($percentage);
    }

    public function titleForLocale(string $locale): string
    {
        return $locale === 'fa'
            ? ($this->titleFa !== '' ? $this->titleFa : $this->titleEn)
            : ($this->titleEn !== '' ? $this->titleEn : $this->titleFa);
    }
}
