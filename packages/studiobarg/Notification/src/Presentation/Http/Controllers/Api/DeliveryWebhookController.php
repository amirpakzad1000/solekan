<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use Studiobarg\Notification\Application\Commands\UpdateNotificationStatusCommand;
use Studiobarg\Notification\Application\Handlers\UpdateNotificationStatusHandler;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderResolverInterface;
use Studiobarg\Notification\Domain\Exceptions\NotificationLogNotFoundException;
use Throwable;

final class DeliveryWebhookController extends Controller
{
    public function __construct(
        private readonly WebhookProviderResolverInterface $resolver,
        private readonly UpdateNotificationStatusHandler $handler,
    ) {}

    public function __invoke(string $provider, Request $request): JsonResponse
    {
        $token = config('notification.webhook_tokens.' . strtolower($provider));
        $supplied = $request->bearerToken();
        if (! is_string($token) || strlen($token) < 32 || ! is_string($supplied) || ! hash_equals($token, $supplied)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        try {
            $strategy = $this->resolver->resolve($provider);
            $parsed = $strategy->parse($request->all());

            $logId = $this->handler->handle(new UpdateNotificationStatusCommand(
                providerReferenceId: $parsed['provider_reference_id'],
                status: $parsed['status'],
                errorMessage: $parsed['error_message'],
                notificationId: $parsed['notification_id'],
            ));

            return response()->json([
                'success' => true,
                'log_id' => $logId,
                'provider' => strtolower($provider),
                'status' => $parsed['status'],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (NotificationLogNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to process delivery webhook.',
            ], 500);
        }
    }
}
