<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

class MediaPolicy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return $this->canBrowseOrUpload($user);
    }

    public function view(?Authenticatable $user, MediaModel $media): bool
    {
        return $this->canBrowseOrUpload($user) || $this->isOwner($user, $media);
    }

    public function create(?Authenticatable $user): bool
    {
        return $this->canBrowseOrUpload($user);
    }

    public function update(?Authenticatable $user, MediaModel $media): bool
    {
        return $this->isFullMediaAdmin($user) || $this->isOwner($user, $media);
    }

    public function delete(?Authenticatable $user, MediaModel $media): bool
    {
        return $this->hasManagePermission($user)
            || $this->hasAnyConfiguredRole($user, 'media.delete_roles', ['super admin', 'super-admin', 'admin', 'content admin'])
            || $this->isOwner($user, $media);
    }

    private function isFullMediaAdmin(?Authenticatable $user): bool
    {
        return $this->hasManagePermission($user)
            || $this->hasAnyConfiguredRole($user, 'media.admin_roles', ['super admin', 'super-admin', 'admin', 'content admin']);
    }

    private function canBrowseOrUpload(?Authenticatable $user): bool
    {
        return $this->isFullMediaAdmin($user)
            || $this->hasAnyConfiguredRole($user, 'media.browse_roles', ['super admin', 'super-admin', 'admin', 'content admin', 'editor', 'author']);
    }

    private function hasManagePermission(?Authenticatable $user): bool
    {
        if ($user === null || !method_exists($user, 'can')) {
            return false;
        }

        $permission = (string) config('media.permissions.manage', 'manage media');

        return $permission !== '' && $user->can($permission);
    }

    /**
     * @param array<int, string> $fallbackRoles
     */
    private function hasAnyConfiguredRole(?Authenticatable $user, string $configKey, array $fallbackRoles): bool
    {
        if ($user === null || !method_exists($user, 'hasRole')) {
            return false;
        }

        $roles = (array) config($configKey, $fallbackRoles);
        foreach ($roles as $role) {
            if ($user->hasRole((string) $role, 'web')) {
                return true;
            }
        }

        return false;
    }

    private function isOwner(?Authenticatable $user, MediaModel $media): bool
    {
        if ($user === null) {
            return false;
        }

        $userId = (string) $user->getAuthIdentifier();
        if ($userId === '') {
            return false;
        }

        $uploadedBy = $media->getCustomProperty('uploaded_by');
        if ($uploadedBy !== null && (string) $uploadedBy === $userId) {
            return true;
        }

        return $media->model_type === $user->getMorphClass() && (string) $media->model_id === $userId;
    }
}
