<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Queries;

final readonly class GetTeamMemberDetailQuery
{
    public function __construct(
        public string $identifier,
        public string $locale,
        public bool $bySlug = true,
        public bool $onlyActive = true,
    ) {}
}
