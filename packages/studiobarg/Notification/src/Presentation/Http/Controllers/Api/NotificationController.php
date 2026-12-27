<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Studiobarg\Notification\Application\Commands\DeleteNotificationCommand;
use Studiobarg\Notification\Application\Commands\MarkAllAsReadCommand;
use Studiobarg\Notification\Application\Commands\MarkAsReadCommand;
use Studiobarg\Notification\Application\Commands\UpdateNotificationSettingsCommand;
use Studiobarg\Notification\Application\Handlers\DeleteNotificationHandler;
use Studiobarg\Notification\Application\Handlers\GetNotificationByIdHandler;
use Studiobarg\Notification\Application\Handlers\GetNotificationSettingsHandler;
use Studiobarg\Notification\Application\Handlers\GetUnreadCountHandler;
use Studiobarg\Notification\Application\Handlers\GetUserNotificationsHandler;
use Studiobarg\Notification\Application\Handlers\MarkAllAsReadHandler;
use Studiobarg\Notification\Application\Handlers\MarkAsReadHandler;
use Studiobarg\Notification\Application\Handlers\UpdateNotificationSettingsHandler;
use Studiobarg\Notification\Application\Queries\GetNotificationByIdQuery;
use Studiobarg\Notification\Application\Queries\GetNotificationSettingsQuery;
use Studiobarg\Notification\Application\Queries\GetUnreadCountQuery;
use Studiobarg\Notification\Application\Queries\GetUserNotificationsQuery;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;
use Studiobarg\Notification\Presentation\Http\Requests\ListNotificationsRequest;
use Studiobarg\Notification\Presentation\Http\Requests\UpdateNotificationSettingsRequest;
use Throwable;

final class NotificationController extends Controller
{
    public function index(
        ListNotificationsRequest $request,
        GetUserNotificationsHandler $handler,
    ): JsonResponse {
        $result = $handler->handle(new GetUserNotificationsQuery(
            recipientId: $this->userId($request),
            page: (int) $request->input('page', 1),
            perPage: (int) $request->input('per_page', 20),
            unreadOnly: $request->boolean('unread_only'),
            channel: $request->input('channel'),
        ));

        return response()->json($result->toArray());
    }

    public function show(
        Request $request,
        string $id,
        GetNotificationByIdHandler $handler,
    ): JsonResponse {
        try {
            $dto = $handler->handle(new GetNotificationByIdQuery(
                notificationId: $id,
                recipientId: $this->userId($request),
            ));
        } catch (NotificationNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json(['data' => $dto->toArray()]);
    }

    public function unreadCount(
        Request $request,
        GetUnreadCountHandler $handler,
    ): JsonResponse {
        $count = $handler->handle(new GetUnreadCountQuery($this->userId($request)));

        return response()->json(['unread_count' => $count]);
    }

    public function markAsRead(
        Request $request,
        string $id,
        MarkAsReadHandler $handler,
    ): JsonResponse {
        try {
            $handler->handle(new MarkAsReadCommand(
                notificationId: $id,
                recipientId: $this->userId($request),
            ));
        } catch (NotificationNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function markAllAsRead(
        Request $request,
        MarkAllAsReadHandler $handler,
    ): JsonResponse {
        $marked = $handler->handle(new MarkAllAsReadCommand($this->userId($request)));

        return response()->json([
            'message' => 'Notifications marked as read.',
            'marked' => $marked,
        ]);
    }

    public function destroy(
        Request $request,
        string $id,
        DeleteNotificationHandler $handler,
    ): JsonResponse {
        try {
            $handler->handle(new DeleteNotificationCommand(
                notificationId: $id,
                recipientId: $this->userId($request),
            ));
        } catch (NotificationNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }

        return response()->json(['message' => 'Notification deleted.']);
    }

    public function settings(
        Request $request,
        GetNotificationSettingsHandler $handler,
    ): JsonResponse {
        $dto = $handler->handle(new GetNotificationSettingsQuery($this->userId($request)));

        return response()->json(['data' => $dto->toArray()]);
    }

    public function updateSettings(
        UpdateNotificationSettingsRequest $request,
        UpdateNotificationSettingsHandler $handler,
    ): JsonResponse {
        $dto = $handler->handle(new UpdateNotificationSettingsCommand(
            userId: $this->userId($request),
            channelPreferences: $request->validated('channel_preferences'),
        ));

        return response()->json([
            'message' => 'Notification settings updated.',
            'data' => $dto->toArray(),
        ]);
    }

    private function userId(Request $request): string
    {
        return (string) $request->user()->getAuthIdentifier();
    }
}
