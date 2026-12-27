<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Adapters;

use Studiobarg\Team\Application\DTO\TeamInquiryDTO;
use Studiobarg\Team\Domain\Ports\TeamInquiryPortInterface;

final class NullTeamInquiryAdapter implements TeamInquiryPortInterface
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function submit(TeamInquiryDTO $inquiry): bool
    {
        return false;
    }
}
