<?php

declare(strict_types=1);

namespace Studiobarg\Form\Presentation\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

/**
 * Fail-closed authorization policy for managing Forms, Fields, and Submissions.
 */
final class FormPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->canManageForms($user);
    }

    public function view(Authenticatable $user, EloquentForm $form): bool
    {
        return $this->canManageForms($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->canManageForms($user);
    }

    public function update(Authenticatable $user, EloquentForm $form): bool
    {
        return $this->canManageForms($user);
    }

    public function delete(Authenticatable $user, EloquentForm $form): bool
    {
        return $this->canManageForms($user);
    }

    public function manageFields(Authenticatable $user, EloquentForm $form): bool
    {
        return $this->canManageForms($user);
    }

    public function manageSubmissions(Authenticatable $user, EloquentForm $form): bool
    {
        return $this->canManageForms($user);
    }

    private function canManageForms(Authenticatable $user): bool
    {
        $permissions = (array) config('form.permissions.manage', ['manage forms', 'manage-forms']);

        foreach ($permissions as $permission) {
            if (! is_string($permission) || $permission === '') {
                continue;
            }

            try {
                if (Gate::forUser($user)->allows($permission) || (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo($permission))) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail-closed when permission does not exist or guard mismatches
            }
        }

        return false;
    }
}
