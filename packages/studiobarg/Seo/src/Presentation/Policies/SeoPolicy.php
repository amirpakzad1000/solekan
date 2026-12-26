<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\Seo\Infrastructure\Persistence\EloquentSeoMeta;

final class SeoPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->canManageSeo($user);
    }

    public function view(Authenticatable $user, ?EloquentSeoMeta $seoMeta = null): bool
    {
        return $this->canManageSeo($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->canManageSeo($user);
    }

    public function update(Authenticatable $user, ?EloquentSeoMeta $seoMeta = null): bool
    {
        return $this->canManageSeo($user);
    }

    public function delete(Authenticatable $user, ?EloquentSeoMeta $seoMeta = null): bool
    {
        return $this->canManageSeo($user);
    }

    private function canManageSeo(Authenticatable $user): bool
    {
        $permissions = (array) config('seo.permissions.manage', ['manage seo', 'manage-seo']);

        foreach ($permissions as $permission) {
            if (!is_string($permission) || $permission === '') {
                continue;
            }

            try {
                if (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Throwable) {
                // Optional permission package may not have this permission.
            }
            if (\Illuminate\Support\Facades\Gate::forUser($user)->allows($permission)) {
                return true;
            }
        }

        return false;
    }
}
