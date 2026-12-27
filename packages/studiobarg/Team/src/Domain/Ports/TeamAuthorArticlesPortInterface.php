<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

use Studiobarg\Team\Application\DTO\TeamAuthorArticleDTO;

interface TeamAuthorArticlesPortInterface
{
    /**
     * @return list<TeamAuthorArticleDTO>
     */
    public function getRecentByAuthor(?string $userId, string $locale, int $limit = 3): array;
}
