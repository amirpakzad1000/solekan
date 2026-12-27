<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Studiobarg\Notification\Application\Commands\TrackOpenCommand;
use Studiobarg\Notification\Application\Contracts\TrackingBurstProtectorInterface;
use Studiobarg\Notification\Domain\Entities\TrackingEvent;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TrackingRepositoryInterface;

final class TrackOpenHandler
{
    private const TRANSPARENT_GIF_BASE64 = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    private const MAX_USER_AGENT_LENGTH = 255;

    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
        private readonly TrackingRepositoryInterface $tracking,
        private readonly ?TrackingBurstProtectorInterface $burstProtector = null,
    ) {}

    public function handle(TrackOpenCommand $command): Response
    {
        $notification = $this->notifications->findByTrackingCode($command->trackingCode);

        if ($notification === null) {
            return $this->pixelResponse(404);
        }

        // Email scanner bot countermeasure:
        // If burst threshold exceeded (e.g. 5 opens within 2s from same IP),
        // gracefully return transparent pixel without logging duplicate events.
        $isBurst = $this->burstProtector?->isBurst('open', $command->trackingCode, $command->ipAddress) ?? false;

        if (! $isBurst) {
            $this->tracking->save(TrackingEvent::open(
                id: (string) Str::uuid(),
                notificationId: $notification->getId(),
                ipAddress: $command->ipAddress,
                userAgent: $this->clip($command->userAgent),
            ));
        }

        return $this->pixelResponse(200);
    }

    /**
     * A dead code still gets a well-formed pixel: an error page would surface as a
     * broken image in the recipient's mail client, while the status keeps it out of analytics.
     */
    private function pixelResponse(int $status): Response
    {
        $gif = base64_decode(self::TRANSPARENT_GIF_BASE64, true) ?: '';

        return new Response($gif, $status, [
            'Content-Type' => 'image/gif',
            'Content-Length' => (string) strlen($gif),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Thu, 01 Jan 1970 00:00:00 GMT',
        ]);
    }

    private function clip(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr(trim($value), 0, self::MAX_USER_AGENT_LENGTH) ?: null;
    }
}
