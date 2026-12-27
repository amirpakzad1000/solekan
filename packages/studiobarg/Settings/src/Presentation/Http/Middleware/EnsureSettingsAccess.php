<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fail-closed middleware enforcing authenticated Settings management permissions.
 */
final class EnsureSettingsAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403, 'Authentication required to manage settings.');
        }

        if (! Gate::forUser($user)->allows('viewAny', SettingModel::class)) {
            abort(403, 'You are not allowed to manage settings.');
        }

        return $next($request);
    }
}
