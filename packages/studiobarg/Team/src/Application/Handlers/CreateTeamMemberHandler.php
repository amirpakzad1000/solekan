<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Studiobarg\Team\Application\Commands\CreateTeamMemberCommand;
use Studiobarg\Team\Domain\Entities\TeamMember;
use Studiobarg\Team\Domain\Events\TeamMemberCreated;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;
use Studiobarg\Team\Domain\Ports\TeamMediaPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSeoPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Domain\Services\TeamCacheManagerInterface;
use Studiobarg\Team\Domain\ValueObjects\SkillPercentage;
use Studiobarg\Team\Domain\ValueObjects\SocialLinks;

final class CreateTeamMemberHandler
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly TeamSlugPortInterface $slugPort,
        private readonly TeamSeoPortInterface $seoPort,
        private readonly TeamMediaPortInterface $mediaPort,
        private readonly TeamEventPublisherInterface $eventPublisher,
        private readonly TeamCacheManagerInterface $cacheManager,
    ) {}

    public function handle(CreateTeamMemberCommand $command): TeamMember
    {
        $skills = [];
        foreach ($command->skills as $index => $skill) {
            $pct = new SkillPercentage((int) ($skill['percentage'] ?? 0));
            $skills[] = [
                'title_fa'   => trim((string) ($skill['title_fa'] ?? '')),
                'title_en'   => trim((string) ($skill['title_en'] ?? '')),
                'percentage' => $pct->value,
                'sort_order' => (int) ($skill['sort_order'] ?? $index),
            ];
        }

        $socialLinks = (new SocialLinks($command->socialLinks))->toArray();

        $member = DB::transaction(function () use ($command, $skills, $socialLinks): TeamMember {
            $member = $this->repository->create([
                'user_id'          => $command->userId,
                'department'       => $command->department,
                'experience_years' => max(0, min(100, $command->experienceYears)),
                'email'            => $command->email,
                'phone'            => $command->phone,
                'social_links'     => $socialLinks,
                'is_featured'      => $command->isFeatured,
                'is_active'        => $command->isActive,
                'sort_order'       => $command->sortOrder,
                'translations'     => $command->translations,
                'skills'           => $skills,
                'experiences'      => $command->experiences,
            ]);

            if ($command->cardImage !== null || $command->portraitImage !== null) {
                $model = $this->repository->findModelById($member->id->value);
                $this->mediaPort->attachUploads($model, $command->cardImage, $command->portraitImage);
            }

            return $member;
        });

        $this->slugPort->syncCreated($member->id->value, $command->translations);
        $this->seoPort->syncMemberSeo($member->id->value, $command->translations, $member->isActive);
        $this->cacheManager->flushTeamCache();

        $this->eventPublisher->publish(new TeamMemberCreated(
            teamMemberId: $member->id->value,
            translations: $command->translations,
        ));

        return $member;
    }
}
