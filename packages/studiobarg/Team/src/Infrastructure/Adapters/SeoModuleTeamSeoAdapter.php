<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Illuminate\Support\Facades\Log;
use Studiobarg\Seo\Application\Commands\CreateSeoCommand;
use Studiobarg\Seo\Application\Commands\DeleteSeoCommand;
use Studiobarg\Seo\Application\Commands\UpdateSeoCommand;
use Studiobarg\Seo\Application\DTOs\CreateSeoDto;
use Studiobarg\Seo\Application\DTOs\UpdateSeoDto;
use Studiobarg\Seo\Application\Handlers\CreateSeoHandler;
use Studiobarg\Seo\Application\Handlers\DeleteSeoHandler;
use Studiobarg\Seo\Application\Handlers\UpdateSeoHandler;
use Studiobarg\Seo\Domain\Contracts\SeoRepositoryInterface;
use Studiobarg\Seo\Domain\ValueObjects\SeoContextType;
use Studiobarg\Team\Application\DTO\TeamMemberDTO;
use Studiobarg\Team\Application\DTO\TeamSeoHeadDTO;
use Studiobarg\Team\Domain\Ports\TeamSeoPortInterface;
use Studiobarg\Team\Domain\Ports\TeamSlugPortInterface;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;

final class SeoModuleTeamSeoAdapter implements TeamSeoPortInterface
{
    public function __construct(
        private readonly NullTeamSeoAdapter $fallback,
        private readonly SeoRepositoryInterface $seoRepository,
        private readonly CreateSeoHandler $createHandler,
        private readonly UpdateSeoHandler $updateHandler,
        private readonly DeleteSeoHandler $deleteHandler,
        private readonly TeamSlugPortInterface $slugPort,
    ) {}

    public function buildArchiveMeta(string $locale, string $canonicalUrl, array $hreflangUrls = []): TeamSeoHeadDTO
    {
        $meta = $this->fallback->buildArchiveMeta($locale, $canonicalUrl, $hreflangUrls);

        return new TeamSeoHeadDTO(
            title: $meta->title,
            description: $meta->description,
            canonicalUrl: $meta->canonicalUrl,
            hreflangAlternates: $meta->hreflangAlternates,
            jsonLd: $meta->jsonLd,
            html: $this->fallback->renderJsonLdScript($meta->jsonLd),
        );
    }

    public function buildMemberMeta(TeamMemberDTO $member, string $locale, string $canonicalUrl, array $hreflangUrls = []): TeamSeoHeadDTO
    {
        $meta = $this->fallback->buildMemberMeta($member, $locale, $canonicalUrl, $hreflangUrls);

        return new TeamSeoHeadDTO(
            title: $meta->title,
            description: $meta->description,
            canonicalUrl: $meta->canonicalUrl,
            hreflangAlternates: $meta->hreflangAlternates,
            jsonLd: $meta->jsonLd,
            html: $this->fallback->renderJsonLdScript($meta->jsonLd),
        );
    }

    public function syncMemberSeo(string $teamMemberId, array $translations, bool $isActive): void
    {
        try {
            $fallbackLocale = (string) config('team.default_locale', 'fa');
            $trans = $translations[$fallbackLocale] ?? reset($translations) ?: [];
            $name = trim((string) ($trans['name'] ?? ''));
            if ($name === '') {
                return;
            }

            $slug = $this->slugPort->getActiveSlug($teamMemberId, $fallbackLocale)
                ?? $this->slugPort->generateSlug($name, $fallbackLocale);
            $position = trim((string) ($trans['position'] ?? ''));
            $metaTitle = trim($name . ($position !== '' ? ' - ' . $position : ''));
            $metaDescription = mb_substr(trim(strip_tags((string) ($trans['short_bio'] ?? $trans['biography'] ?? $metaTitle))), 0, 160);

            $existing = $this->seoRepository->findBySeoable($teamMemberId, TeamMemberModel::class);
            $robots = $isActive ? 'index,follow' : 'noindex,nofollow';

            if ($existing !== null) {
                $this->updateHandler->handle(new UpdateSeoCommand(
                    $existing->id(),
                    new UpdateSeoDto(
                        slug: $slug,
                        metaTitle: $metaTitle,
                        metaDescription: $metaDescription,
                        robots: $robots,
                        schemaType: 'person',
                        isActive: $isActive,
                    )
                ));
            } else {
                $this->createHandler->handle(new CreateSeoCommand(
                    new CreateSeoDto(
                        seoableId: $teamMemberId,
                        seoableType: TeamMemberModel::class,
                        context: SeoContextType::fromString('team'),
                        slug: $slug,
                        metaTitle: $metaTitle,
                        metaDescription: $metaDescription,
                        robots: $robots,
                        schemaType: 'person',
                        sitemapPriority: 0.7,
                        sitemapChangefreq: 'monthly',
                        isActive: $isActive,
                    )
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('SeoModuleTeamSeoAdapter: failed to sync SEO', [
                'team_member_id' => $teamMemberId,
                'error'          => $e->getMessage(),
            ]);
        }
    }

    public function deleteMemberSeo(string $teamMemberId): void
    {
        try {
            $existing = $this->seoRepository->findBySeoable($teamMemberId, TeamMemberModel::class);
            if ($existing !== null) {
                $this->deleteHandler->handle(new DeleteSeoCommand($existing->id()));
            }
        } catch (\Throwable $e) {
            Log::warning('SeoModuleTeamSeoAdapter: failed to delete SEO', [
                'team_member_id' => $teamMemberId,
                'error'          => $e->getMessage(),
            ]);
        }
    }
}
