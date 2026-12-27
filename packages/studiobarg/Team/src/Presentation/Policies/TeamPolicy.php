<?php

declare(strict_types=1);

namespace Studiobarg\Team\Presentation\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;

final class TeamPolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $user): bool
    {
        return $this->hasAnyPermission($user, ['view team', 'manage team', 'manage content']);
    }

    public function view(Authenticatable $user, TeamMemberModel $member): bool
    {
        return $this->hasAnyPermission($user, ['view team', 'manage team', 'manage content']);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->hasAnyPermission($user, ['create team', 'manage team', 'manage content']);
    }

    public function update(Authenticatable $user, TeamMemberModel $member): bool
    {
        return $this->hasAnyPermission($user, ['update team', 'manage team', 'manage content']);
    }

    public function delete(Authenticatable $user, TeamMemberModel $member): bool
    {
        return $this->hasAnyPermission($user, ['delete team', 'manage team', 'manage content']);
    }

    public function restore(Authenticatable $user, TeamMemberModel $member): bool
    {
        return $this->hasAnyPermission($user, ['delete team', 'manage team', 'manage content']);
    }

    public function forceDelete(Authenticatable $user, TeamMemberModel $member): bool
    {
        return $this->hasAnyPermission($user, ['delete team', 'manage team', 'manage content']);
    }

    /**
     * @param array<int, string> $permissions
     */
    private function hasAnyPermission(Authenticatable $user, array $permissions): bool
    {
        if (method_exists($user, 'hasRole')) {
            foreach (['super admin', 'super-admin'] as $superRole) {
                try {
                    if ($user->hasRole($superRole)) {
                        return true;
                    }
                } catch (\Throwable) {
                    // Fail-closed
                }
            }
        }

        if (! method_exists($user, 'hasPermissionTo')) {
            return Gate::forUser($user)->any($permissions);
        }

        foreach ($permissions as $permission) {
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when permission does not exist or guard mismatches.
            }
        }

        return false;
    }
}
