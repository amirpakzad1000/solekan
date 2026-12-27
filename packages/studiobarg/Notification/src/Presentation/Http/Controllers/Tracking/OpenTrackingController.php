<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Controllers\Tracking;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Studiobarg\Notification\Application\Commands\TrackOpenCommand;
use Studiobarg\Notification\Application\Handlers\TrackOpenHandler;

final class OpenTrackingController extends Controller
{
    public function __construct(
        private readonly TrackOpenHandler $handler,
    ) {}

    public function __invoke(Request $request, string $trackingCode): Response
    {
        return $this->handler->handle(new TrackOpenCommand(
            trackingCode: $trackingCode,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        ));
    }
}
