<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Team\Domain\Ports\TeamAuthorArticlesPortInterface;

final class NullTeamAuthorArticlesAdapter implements TeamAuthorArticlesPortInterface
{
    public function getRecentByAuthor(?string $userId, string $locale, int $limit = 3): array
    {
        return [];
    }
}
