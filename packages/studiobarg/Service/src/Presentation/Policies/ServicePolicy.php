<?php
namespace Studiobarg\Service\Presentation\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;

class ServicePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $user): bool
    {
        return $this->hasAnyPermission($user, ['view services', 'services', 'manage services', 'manage-services', 'manage content']);
    }

    public function view(Authenticatable $user, ServiceModel $service): bool
    {
        return $this->hasAnyPermission($user, ['view services', 'services', 'manage services', 'manage-services', 'manage content']);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->hasAnyPermission($user, ['create services', 'services', 'manage services', 'manage-services', 'manage content']);
    }

    public function update(Authenticatable $user, ServiceModel $service): bool
    {
        return $this->hasAnyPermission($user, ['update services', 'services', 'manage services', 'manage-services', 'manage content']);
    }

    public function delete(Authenticatable $user, ServiceModel $service): bool
    {
        return $this->hasAnyPermission($user, ['delete services', 'services', 'manage services', 'manage-services', 'manage content']);
    }

    /**
     * @param array<int, string> $permissions
     */
    private function hasAnyPermission(Authenticatable $user, array $permissions): bool
    {
        if (! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        foreach ($permissions as $permission) {
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when permission does not exist or guard mismatches
            }
        }

        return false;
    }
}
