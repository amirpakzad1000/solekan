<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Services;

use Illuminate\Support\Facades\Route;
use Studiobarg\Team\Application\DTO\HomeTeamMemberDTO;
use Studiobarg\Team\Application\DTO\TeamMemberDTO;
use Studiobarg\Team\Application\DTO\TeamMemberExperienceDTO;
use Studiobarg\Team\Application\DTO\TeamMemberSkillDTO;
use Studiobarg\Team\Domain\Entities\TeamMember;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;

final class TeamMemberMapper
{
    public function __construct(
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamMediaPortInterface $mediaPort,
    ) {}

    public function toDetailDto(TeamMember $member, ?object $model, string $locale, int $fallbackIndex = 0): TeamMemberDTO
    {
        $fallbackLocale = (string) config('app.fallback_locale', 'fa');
        $translation = $member->translation($locale, $fallbackLocale);
        $name = $translation?->name ?? '';
        $slug = $this->resolveSlug($member, $name, $locale);

        $skills = [];
        foreach ($member->skills as $skill) {
            $skills[] = new TeamMemberSkillDTO(
                id: $skill->id,
                title: $skill->titleForLocale($locale),
                titleFa: $skill->titleFa,
                titleEn: $skill->titleEn,
                percentage: $skill->percentage->clamp(),
                sortOrder: $skill->sortOrder,
            );
        }

        $experiences = [];
        foreach ($member->experiences as $exp) {
            $experiences[] = new TeamMemberExperienceDTO(
                id: $exp->id,
                company: $exp->companyForLocale($locale),
                role: $exp->roleForLocale($locale),
                companyFa: $exp->companyFa,
                companyEn: $exp->companyEn,
                roleFa: $exp->roleFa,
                roleEn: $exp->roleEn,
                periodLabel: $exp->periodLabel,
                sortOrder: $exp->sortOrder,
            );
        }

        $translationsArray = [];
        foreach ($member->translations as $loc => $trans) {
            $translationsArray[$loc] = [
                'name'             => $trans->name,
                'position'         => $trans->position,
                'department_label' => $trans->departmentLabel,
                'short_bio'        => $trans->shortBio,
                'bio_title'        => $trans->bioTitle,
                'biography'        => $trans->biography,
                'skills_heading'   => $trans->skillsHeading,
                'skills_summary'   => $trans->skillsSummary,
            ];
        }

        return new TeamMemberDTO(
            id: $member->id->value,
            userId: $member->userId,
            slug: $slug,
            name: $name,
            position: $translation?->position ?? '',
            department: $member->department,
            departmentLabel: $translation?->departmentLabel ?? $member->department,
            experienceYears: $member->experienceYears,
            email: $member->email,
            phone: $member->phone,
            socialLinks: $member->socialLinks->toArray(),
            shortBio: $translation?->shortBio,
            bioTitle: $translation?->bioTitle,
            biography: $translation?->biography,
            skillsHeading: $translation?->skillsHeading,
            skillsSummary: $translation?->skillsSummary,
            cardImageUrl: $this->mediaPort->resolveCardImageUrl($model, $fallbackIndex),
            portraitImageUrl: $this->mediaPort->resolvePortraitImageUrl($model),
            isFeatured: $member->isFeatured,
            isActive: $member->isActive,
            sortOrder: $member->sortOrder,
            skills: $skills,
            experiences: $experiences,
            translations: $translationsArray,
        );
    }

    public function toHomeDto(TeamMember $member, ?object $model, string $locale, int $fallbackIndex = 0): HomeTeamMemberDTO
    {
        $fallbackLocale = (string) config('app.fallback_locale', 'fa');
        $translation = $member->translation($locale, $fallbackLocale);
        $name = $translation?->name ?? '';
        $slug = $this->resolveSlug($member, $name, $locale);

        $url = Route::has('team.show')
            ? route('team.show', ['locale' => $locale, 'slug' => $slug])
            : '/' . $locale . '/team/' . $slug;

        return new HomeTeamMemberDTO(
            id: $member->id->value,
            slug: $slug,
            name: $name,
            position: $translation?->position ?? '',
            departmentLabel: $translation?->departmentLabel ?? $member->department,
            cardImageUrl: $this->mediaPort->resolveCardImageUrl($model, $fallbackIndex),
            socialLinks: $member->socialLinks->toArray(),
            url: $url,
        );
    }

    private function resolveSlug(TeamMember $member, string $name, string $locale): string
    {
        $slug = $this->slugPort->getActiveSlug($member->id->value, $locale);
        if (is_string($slug) && $slug !== '') {
            return $slug;
        }

        if ($name !== '') {
            $generated = $this->slugPort->generateSlug($name, $locale);
            if ($generated !== '') {
                return $generated;
            }
        }

        return $member->id->value;
    }
}
