<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Events;

final readonly class TeamInquirySubmitted
{
    public function __construct(
        public string $teamMemberId,
        public string $senderName,
        public string $senderEmail,
        public ?string $website = null,
        public string $locale = 'fa',
    ) {}
}
