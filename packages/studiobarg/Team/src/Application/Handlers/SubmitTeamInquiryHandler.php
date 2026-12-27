<?php

declare(strict_types=1);

namespace Studiobarg\Team\Application\Handlers;

use Studiobarg\Team\Application\Commands\SubmitTeamInquiryCommand;
use Studiobarg\Team\Application\DTO\TeamInquiryDTO;
use Studiobarg\Team\Domain\Events\TeamInquirySubmitted;
use Studiobarg\Team\Domain\Ports\TeamEventPublisherInterface;
use Studiobarg\Team\Domain\Ports\TeamInquiryPortInterface;

final class SubmitTeamInquiryHandler
{
    public function __construct(
        private readonly TeamInquiryPortInterface $inquiryPort,
        private readonly TeamEventPublisherInterface $eventPublisher,
    ) {}

    public function isAvailable(): bool
    {
        return $this->inquiryPort->isAvailable();
    }

    public function handle(SubmitTeamInquiryCommand $command): bool
    {
        if (! $this->isAvailable()) {
            return false;
        }

        $dto = new TeamInquiryDTO(
            teamMemberId: $command->teamMemberId,
            teamMemberName: $command->teamMemberName,
            senderName: $command->senderName,
            senderEmail: $command->senderEmail,
            website: $command->website,
            message: $command->message,
            locale: $command->locale,
            ipAddress: $command->ipAddress,
            userAgent: $command->userAgent,
        );

        $result = $this->inquiryPort->submit($dto);

        if ($result) {
            $this->eventPublisher->publish(new TeamInquirySubmitted(
                teamMemberId: $command->teamMemberId,
                senderName: $command->senderName,
                senderEmail: $command->senderEmail,
                website: $command->website,
                locale: $command->locale,
            ));
        }

        return $result;
    }
}
