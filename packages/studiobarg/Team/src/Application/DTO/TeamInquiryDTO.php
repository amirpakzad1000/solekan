<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\DTO;

final readonly class TeamInquiryDTO
{
    public function __construct(
        public string $teamMemberId,
        public string $teamMemberName,
        public string $senderName,
        public string $senderEmail,
        public ?string $website,
        public string $message,
        public string $locale = 'fa',
        public ?string $ipAddress = null,
        public ?string $userAgent = null,
    ) {}
}
