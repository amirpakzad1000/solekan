<?php

namespace Studiobarg\User\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StoreUserIp
{
    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user) {
            $currentIp = $request->ip();

            // فقط اگر IP تغییر کرده باشد
            if ($user->ip !== $currentIp) {
                // استفاده از update برای امنیت و جلوگیری از MassAssignmentException
                $user->update(['ip' => $currentIp]);
            }
        }

        return $next($request);
    }
}
