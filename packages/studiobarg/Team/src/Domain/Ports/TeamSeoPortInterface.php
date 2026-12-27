<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

use Studiobarg\Team\Application\DTO\TeamMemberDTO;
use Studiobarg\Team\Application\DTO\TeamSeoHeadDTO;

interface TeamSeoPortInterface
{
    public function buildArchiveMeta(string $locale, string $canonicalUrl, array $hreflangUrls = []): TeamSeoHeadDTO;

    public function buildMemberMeta(TeamMemberDTO $member, string $locale, string $canonicalUrl, array $hreflangUrls = []): TeamSeoHeadDTO;

    /**
     * @param array<string, array<string, mixed>> $translations
     */
    public function syncMemberSeo(string $teamMemberId, array $translations, bool $isActive): void;

    public function deleteMemberSeo(string $teamMemberId): void;
}
