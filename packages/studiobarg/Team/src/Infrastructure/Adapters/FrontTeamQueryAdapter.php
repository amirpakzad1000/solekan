<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Front\Application\Contracts\TeamQueryPortInterface as FrontTeamQueryPortInterface;
use Studiobarg\Front\Application\DTO\HomeTeamMemberDTO as FrontHomeTeamMemberDTO;
use Studiobarg\Team\Domain\Ports\TeamQueryPortInterface;

final class FrontTeamQueryAdapter implements FrontTeamQueryPortInterface
{
    public function __construct(
        private readonly TeamQueryPortInterface $teamQuery,
    ) {}

    /**
     * @return list<FrontHomeTeamMemberDTO>
     */
    public function getHomeTeamMembers(string $locale, int $limit = 4): array
    {
        $items = $this->teamQuery->getFeaturedMembers($locale, $limit);
        $result = [];

        foreach ($items as $item) {
            $result[] = new FrontHomeTeamMemberDTO(
                id: $item->id,
                slug: $item->slug,
                name: $item->name,
                position: $item->position,
                departmentLabel: $item->departmentLabel,
                cardImageUrl: $item->cardImageUrl,
                socialLinks: $item->socialLinks,
                url: $item->url,
            );
        }

        return $result;
    }
}
