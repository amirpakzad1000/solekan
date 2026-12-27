<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class HomeTeamMemberDTO
{
    /**
     * @param array<string, string> $socialLinks
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public string $position,
        public ?string $departmentLabel,
        public string $cardImageUrl,
        public array $socialLinks,
        public string $url,
    ) {}
}
