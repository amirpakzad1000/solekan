<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Entities;

use Studiobarg\Team\Domain\ValueObjects\SocialLinks;
use Studiobarg\Team\Domain\ValueObjects\TeamMemberId;

final class TeamMember
{
    /** @var list<object> */
    private array $domainEvents = [];

    /**
     * @param array<string, TeamMemberTranslation> $translations
     * @param list<TeamMemberSkill> $skills
     * @param list<TeamMemberExperience> $experiences
     */
    public function __construct(
        public readonly TeamMemberId $id,
        public ?string $userId,
        public ?string $department,
        public int $experienceYears,
        public ?string $email,
        public ?string $phone,
        public SocialLinks $socialLinks,
        public bool $isFeatured,
        public bool $isActive,
        public int $sortOrder,
        public array $translations = [],
        public array $skills = [],
        public array $experiences = [],
    ) {}

    public function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /**
     * @return list<object>
     */
    public function pullEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    public function translation(string $locale, string $fallbackLocale = 'fa'): ?TeamMemberTranslation
    {
        return $this->translations[$locale]
            ?? $this->translations[$fallbackLocale]
            ?? ($this->translations !== [] ? reset($this->translations) : null);
    }
}
