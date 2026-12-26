<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Presentation\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Studiobarg\Slug\Application\Services\SlugServiceInterface;
use Studiobarg\Slug\Infrastructure\Services\SlugService;

class SlugRedirectController extends Controller
{
    public function __construct(
        private readonly SlugServiceInterface $slugService,
    ) {}

    public function redirect(Request $request, string $path): RedirectResponse
    {
        $newPath = $this->slugService->resolveRedirect($path);

        if (!$newPath || !SlugService::isSafeRelativePath($newPath)) {
            abort(404);
        }

        return redirect(
            '/' . ltrim($newPath, '/'),
            (int) config('slug.history.redirect_status', 301)
        );
    }
}
