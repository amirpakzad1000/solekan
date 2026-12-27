<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Controllers\Tracking;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Studiobarg\Notification\Application\Commands\TrackClickCommand;
use Studiobarg\Notification\Application\Handlers\TrackClickHandler;
use Studiobarg\Notification\Domain\Exceptions\InvalidTrackingTargetException;
use Studiobarg\Notification\Domain\Exceptions\TrackingCodeNotFoundException;
use Symfony\Component\HttpFoundation\Response;

final class ClickTrackingController extends Controller
{
    public function __construct(
        private readonly TrackClickHandler $handler,
    ) {}

    public function __invoke(Request $request, string $trackingCode): RedirectResponse
    {
        $encodedTarget = $request->query('url');

        try {
            return $this->handler->handle(new TrackClickCommand(
                trackingCode: $trackingCode,
                encodedTarget: is_string($encodedTarget) ? $encodedTarget : null,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            ));
        } catch (TrackingCodeNotFoundException) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (InvalidTrackingTargetException) {
            abort(Response::HTTP_BAD_REQUEST);
        }
    }
}
