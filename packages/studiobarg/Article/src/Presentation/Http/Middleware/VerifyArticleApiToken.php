<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyArticleApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = config('article.automation_token');
        $hasConfiguredToken = is_string($configuredToken) && trim($configuredToken) !== '';

        $providedToken = $request->header('X-API-KEY')
            ?? $request->bearerToken();

        // 1. Timing-safe comparison with configured automation token
        if ($hasConfiguredToken && is_string($providedToken) && hash_equals($configuredToken, $providedToken)) {
            return $next($request);
        }

        // 2. Check if user is authenticated via Sanctum guard
        try {
            if (auth('sanctum')->check()) {
                return $next($request);
            }
        } catch (\Throwable) {
            // Guard against unmigrated personal_access_tokens table in isolated test environments
        }

        // 3. Fail-closed: reject if token is not configured or disabled
        if (!$hasConfiguredToken) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Automation token is not configured or disabled.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 4. Reject if token was not provided
        if (!is_string($providedToken) || trim($providedToken) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Missing authentication token.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 5. Reject if token is invalid
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized: Invalid authentication token.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
