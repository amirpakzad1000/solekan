<?php

declare(strict_types=1);

namespace Studiobarg\Common\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

final class NotificationController extends Controller
{
    public function markAllAsRead(): RedirectResponse
    {
        auth()->user()?->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
