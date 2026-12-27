<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

use Studiobarg\Team\Application\DTO\HomeTeamMemberDTO;

interface TeamQueryPortInterface
{
    /**
     * @return list<HomeTeamMemberDTO>
     */
    public function getFeaturedMembers(string $locale, int $limit = 4): array;

    /**
     * @return list<HomeTeamMemberDTO>
     */
    public function getActiveMembers(string $locale, int $limit = 12): array;
}
