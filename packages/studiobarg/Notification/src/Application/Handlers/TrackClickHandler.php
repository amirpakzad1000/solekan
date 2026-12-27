<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Studiobarg\Notification\Application\Commands\TrackClickCommand;
use Studiobarg\Notification\Application\Contracts\TrackingBurstProtectorInterface;
use Studiobarg\Notification\Domain\Entities\TrackingEvent;
use Studiobarg\Notification\Domain\Exceptions\InvalidTrackingTargetException;
use Studiobarg\Notification\Domain\Exceptions\TrackingCodeNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TrackingRepositoryInterface;
use Studiobarg\Notification\Domain\Services\NotificationTrackerService;

final class TrackClickHandler
{
    private const MAX_USER_AGENT_LENGTH = 255;

    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly TrackingRepositoryInterface $tracking,
        private readonly ?TrackingBurstProtectorInterface $burstProtector = null,
    ) {}

    public function handle(TrackClickCommand $command): RedirectResponse
    {
        $notification = $this->notifications->findByTrackingCode($command->trackingCode);

        if ($notification === null) {
            throw TrackingCodeNotFoundException::byCode($command->trackingCode);
        }

        $target = $command->encodedTarget === null
            ? null
            : NotificationTrackerService::decodeTargetUrl($command->encodedTarget);

        // The code alone is not authorization to redirect to an arbitrary HTTP URL.
        // Match the exact canonical target in the stored, rewritten message body.
        if ($target === null || ! preg_match(
            '~/' . preg_quote($command->trackingCode, '~') . '\?url='
                . preg_quote(NotificationTrackerService::encodeTargetUrl($target), '~') . '(?![A-Za-z0-9_-])~',
            $notification->getPayload()->getBody()
        )) {
            throw InvalidTrackingTargetException::forCode($command->trackingCode);
        }

        // Email scanner bot countermeasure:
        // If burst threshold exceeded (e.g. 5 clicks within 2s from same IP),
        // gracefully redirect without polluting analytics with duplicate DB rows.
        $isBurst = $this->burstProtector?->isBurst('click', $command->trackingCode, $command->ipAddress) ?? false;

        if (! $isBurst) {
            $this->tracking->save(TrackingEvent::click(
                id: (string) Str::uuid(),
                notificationId: $notification->getId(),
                targetUrl: $target,
                ipAddress: $command->ipAddress,
                userAgent: $this->clip($command->userAgent),
            ));
        }

        return new RedirectResponse($target);
    }

    private function clip(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr(trim($value), 0, self::MAX_USER_AGENT_LENGTH) ?: null;
    }
}
