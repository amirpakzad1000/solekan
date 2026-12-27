<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Presentation\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Studiobarg\Notification\Application\Commands\RetryFailedNotificationCommand;
use Studiobarg\Notification\Application\Commands\SendNotificationCommand;
use Studiobarg\Notification\Application\Handlers\GetNotificationByIdHandler;
use Studiobarg\Notification\Application\Handlers\GetUserNotificationsHandler;
use Studiobarg\Notification\Application\Handlers\RetryFailedNotificationHandler;
use Studiobarg\Notification\Application\Handlers\SendNotificationHandler;
use Studiobarg\Notification\Application\Queries\GetNotificationByIdQuery;
use Studiobarg\Notification\Application\Queries\GetUserNotificationsQuery;
use Studiobarg\Notification\Domain\Contracts\RecipientResolverInterface;
use Studiobarg\Notification\Domain\Exceptions\ChannelDisabledException;
use Studiobarg\Notification\Domain\Exceptions\NotificationNotFoundException;
use Studiobarg\Notification\Domain\Exceptions\TemplateNotFoundException;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationStatus;
use Studiobarg\Notification\Presentation\Http\Requests\ListNotificationsRequest;
use Studiobarg\Notification\Presentation\Http\Requests\SendNotificationRequest;
use Throwable;

final class NotificationController extends Controller
{
    public function index(
        ListNotificationsRequest $request,
        GetUserNotificationsHandler $handler,
    ): View {
        $result = $handler->handle(new GetUserNotificationsQuery(
            recipientId: $request->input('recipient_id'),
            page: (int) $request->input('page', 1),
            perPage: (int) $request->input('per_page', 20),
            unreadOnly: $request->boolean('unread_only'),
            channel: $request->input('channel'),
            status: $request->input('status'),
        ));

        $notifications = new LengthAwarePaginator(
            items: $result->items,
            total: $result->total,
            perPage: $result->perPage,
            currentPage: $result->page,
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('Notification::admin.index', [
            'notifications' => $notifications,
            'channels' => NotificationChannel::all(),
            'statuses' => [
                NotificationStatus::PENDING,
                NotificationStatus::QUEUED,
                NotificationStatus::SENT,
                NotificationStatus::FAILED,
                NotificationStatus::READ,
            ],
            'filters' => [
                'recipient_id' => $request->input('recipient_id'),
                'channel' => $request->input('channel'),
                'status' => $request->input('status'),
            ],
        ]);
    }

    public function create(RecipientResolverInterface $recipientResolver): View
    {
        $users = $recipientResolver->allRecipients(100);

        return view('Notification::admin.create', [
            'users' => $users,
            'channels' => NotificationChannel::all(),
        ]);
    }

    public function store(
        SendNotificationRequest $request,
        SendNotificationHandler $handler,
        RecipientResolverInterface $recipientResolver,
    ): RedirectResponse {
        $recipient = $recipientResolver->resolve($request->validated('recipient_id'));
        if ($recipient === null) {
            return back()->withInput()->withErrors(['recipient_id' => 'Recipient not found.']);
        }

        try {
            $ids = $handler->handle(new SendNotificationCommand(
                recipientId: $request->validated('recipient_id'),
                title: $request->validated('title'),
                body: $request->validated('body'),
                channels: $request->validated('channels'),
                data: $request->validated('data') ?? [],
                email: $request->validated('email') ?? $recipient->getEmail(),
                mobile: $request->validated('mobile') ?? $recipient->getMobile(),
                templateCode: $request->validated('template_code'),
            ));
        } catch (ChannelDisabledException $e) {
            return back()->withInput()->withErrors(['channels' => $e->getMessage()]);
        } catch (TemplateNotFoundException $e) {
            return back()->withInput()->withErrors(['template_code' => $e->getMessage()]);
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['title' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.notifications.index')
            ->with('success', 'اعلان با موفقیت در صف ارسال قرار گرفت. (' . count($ids) . ' کانال)');
    }

    public function show(
        string $id,
        GetNotificationByIdHandler $handler,
    ): View|RedirectResponse {
        try {
            $notification = $handler->handle(new GetNotificationByIdQuery($id));
        } catch (NotificationNotFoundException) {
            return redirect()
                ->route('admin.notifications.index')
                ->withErrors(['notification' => 'اعلان مورد نظر یافت نشد.']);
        }

        return view('Notification::admin.show', [
            'notification' => $notification,
        ]);
    }

    public function retry(
        string $id,
        RetryFailedNotificationHandler $handler,
    ): RedirectResponse {
        try {
            $handler->handle(new RetryFailedNotificationCommand($id));
        } catch (NotificationNotFoundException) {
            return redirect()
                ->route('admin.notifications.index')
                ->withErrors(['notification' => 'اعلان مورد نظر یافت نشد.']);
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.notifications.show', $id)
                ->withErrors(['retry' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.notifications.show', $id)
            ->with('success', 'اعلان مجدداً در صف ارسال قرار گرفت.');
    }
}
