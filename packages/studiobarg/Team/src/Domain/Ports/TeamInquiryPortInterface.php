<?php

declare(strict_types=1);

namespace Studiobarg\Team\Domain\Ports;

use Studiobarg\Team\Application\DTO\TeamInquiryDTO;

interface TeamInquiryPortInterface
{
    public function isAvailable(): bool;

    public function submit(TeamInquiryDTO $inquiry): bool;
}
