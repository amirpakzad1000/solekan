<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Infrastructure\Services\SlugService;
use Symfony\Component\HttpFoundation\Response;

class SlugRedirectMiddleware
{
    public function __construct(
        private readonly SlugServiceInterface $slugService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() === 404 && config('slug.history.auto_redirect', true)) {
            $path = ltrim($request->getPathInfo(), '/');
            $redirectTo = $this->slugService->resolveRedirect($path);

            if ($redirectTo && SlugService::isSafeRelativePath($redirectTo)) {
                $status = (int) config('slug.history.redirect_status', 301);

                return redirect('/' . ltrim($redirectTo, '/'), $status);
            }
        }

        return $response;
    }
}
