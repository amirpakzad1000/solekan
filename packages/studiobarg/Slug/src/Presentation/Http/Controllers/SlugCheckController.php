<?php

declare(strict_types=1);

namespace Studiobarg\Slug\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;

/**
 * AJAX endpoint for slug uniqueness check.
 *
 * GET /admin/slug/check?entity_type=category&lang=fa&slug=my-slug
 */
final class SlugCheckController extends Controller
{
    public function __construct(
        private readonly SlugRepositoryInterface $slugRepository,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (!$this->canManageSlugs($request)) {
            abort(403);
        }

        $slug = trim((string) $request->query('slug', ''));
        $entityType = trim((string) $request->query('entity_type', ''));
        $lang = trim((string) $request->query('lang', app()->getLocale()));
        $excludeId = $request->query('exclude_id');

        if ($slug === '' || $entityType === '') {
            return response()->json([
                'available' => false,
                'error' => __('slug::slug.validation.required'),
            ], 422);
        }

        if (!Schema::hasTable('slugs')) {
            return response()->json(['available' => true]);
        }

        $exists = $this->slugRepository->existsBySuffix(
            slugSuffix: $slug,
            modelType: $entityType,
            locale: $lang,
            excludeModelId: $excludeId !== null && $excludeId !== '' ? (string) $excludeId : null,
        );

        return response()->json(['available' => !$exists]);
    }

    private function canManageSlugs(Request $request): bool
    {
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        $permissions = array_values(array_filter(
            (array) config('slug.permissions.manage', []),
            static fn ($permission): bool => is_string($permission) && trim($permission) !== '',
        ));
        if ($permissions === []) {
            return false;
        }

        if (!method_exists($user, 'hasPermissionTo')) {
            return Gate::forUser($user)->any($permissions);
        }

        foreach ($permissions as $permission) {
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Throwable) {
                // Ignore missing permission in host DB and check next
            }
        }

        // Allow super admin / admin role when permissions table isn't seeded for slugs
        if (method_exists($user, 'hasAnyRole')) {
            try {
                if ($user->hasAnyRole(['super admin', 'admin'])) {
                    return true;
                }
            } catch (\Throwable) {
            }
        }

        return false;
    }
}
