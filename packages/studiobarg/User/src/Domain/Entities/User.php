<?php

declare(strict_types=1);

namespace Studiobarg\User\Domain\Entities;

use DateTimeImmutable;
use InvalidArgumentException;
use Studiobarg\User\Domain\ValueObjects\RoleName;
use Studiobarg\User\Domain\Enums\UserStatus;
use Studiobarg\User\Domain\ValueObjects\Email;
use Studiobarg\User\Domain\ValueObjects\Mobile;
use Studiobarg\User\Domain\ValueObjects\Password;
use Studiobarg\User\Domain\ValueObjects\UserId;
use Studiobarg\User\Domain\ValueObjects\Username;

/**
 * User Domain Entity (Aggregate Root)
 * 
 * Fortified Domain Security & Architecture:
 * - Pure Domain Model: Zero ORM/Eloquent infrastructure dependencies (HasUuids removed).
 * - Zero Real Estate concepts (completely purged).
 * - Full Integration with RolePermission module: Manages roles via RoleName Value Objects.
 * - Collation-safe Super Admin and Admin authorization checks.
 * - Encapsulated state mutations with domain events.
 */
final class User
{
    private array $domainEvents = [];

    /**
     * @var array<string, RoleName>
     */
    private array $roles = [];

    /**
     * @param array<RoleName|string> $roles
     */
    public function __construct(
        private readonly UserId $id,
        private string $name,
        private Email $email,
        private UserStatus $status,
        private ?Mobile $mobile = null,
        private ?Password $password = null,
        private ?Username $username = null,
        private ?DateTimeImmutable $emailVerifiedAt = null,
        private ?DateTimeImmutable $mobileVerifiedAt = null,
        private ?DateTimeImmutable $createdAt = null,
        private ?DateTimeImmutable $updatedAt = null,
        array $roles = []
    ) {
        $this->syncRoles($roles);
    }

    public function id(): UserId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): Email
    {
        return $this->email;
    }

    public function status(): UserStatus
    {
        return $this->status;
    }

    public function mobile(): ?Mobile
    {
        return $this->mobile;
    }

    public function password(): ?Password
    {
        return $this->password;
    }

    public function username(): ?Username
    {
        return $this->username;
    }

    public function emailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function mobileVerifiedAt(): ?DateTimeImmutable
    {
        return $this->mobileVerifiedAt;
    }

    public function createdAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // --- State Invariants & Helpers ---

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isInactive(): bool
    {
        return $this->status->isInactive();
    }

    public function isBanned(): bool
    {
        return $this->status->isBanned();
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function isMobileVerified(): bool
    {
        return $this->mobileVerifiedAt !== null;
    }

    // --- Domain Mutations ---

    public function changeName(string $name): void
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            throw new InvalidArgumentException('User name cannot be empty.');
        }
        $this->name = $trimmed;
        $this->touch();
    }

    public function changeEmail(Email $email): void
    {
        $this->email = $email;
        $this->emailVerifiedAt = null; // Email re-verification required upon change
        $this->touch();
    }

    public function changeMobile(?Mobile $mobile): void
    {
        $this->mobile = $mobile;
        $this->mobileVerifiedAt = null; // Mobile re-verification required upon change
        $this->touch();
    }

    public function changeUsername(?Username $username): void
    {
        $this->username = $username;
        $this->touch();
    }

    public function changePassword(Password $newPassword): void
    {
        $this->password = $newPassword;
        $this->touch();
    }

    public function activate(): void
    {
        $this->status = UserStatus::ACTIVE;
        $this->touch();
    }

    public function deactivate(): void
    {
        $this->status = UserStatus::INACTIVE;
        $this->touch();
    }

    public function ban(): void
    {
        $this->status = UserStatus::BANNED;
        $this->touch();
    }

    public function verifyEmail(): void
    {
        $this->emailVerifiedAt = new DateTimeImmutable();
        $this->touch();
    }

    public function verifyMobile(): void
    {
        $this->mobileVerifiedAt = new DateTimeImmutable();
        $this->touch();
    }

    // --- Role & Authorization Integration (RolePermission Module) ---

    /**
     * @return array<RoleName>
     */
    public function roles(): array
    {
        return array_values($this->roles);
    }

    /**
     * @return array<string>
     */
    public function roleNames(): array
    {
        return array_keys($this->roles);
    }

    public function hasRole(RoleName|string|\Stringable $role): bool
    {
        $key = strtolower(trim($role instanceof RoleName ? $role->getValue() : (string) $role));
        return isset($this->roles[$key]);
    }

    /**
     * Check if user is a Super Admin.
     * Uses Collation-safe and normalization checks in RoleName.
     */
    public function isSuperAdmin(): bool
    {
        foreach ($this->roles as $role) {
            if ($role->isSuperAdmin()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if user has administrative privileges (Super Admin or Admin).
     */
    public function isAdmin(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        return $this->hasRole('admin');
    }

    public function assignRole(RoleName|string|\Stringable $role): void
    {
        $roleName = $role instanceof RoleName ? $role : RoleName::fromString((string) $role);
        $key = strtolower(trim($roleName->getValue()));
        $this->roles[$key] = $roleName;
        $this->touch();
    }

    public function removeRole(RoleName|string|\Stringable $role): void
    {
        $key = strtolower(trim($role instanceof RoleName ? $role->getValue() : (string) $role));
        unset($this->roles[$key]);
        $this->touch();
    }

    /**
     * Synchronize roles for this user.
     * 
     * @param array<RoleName|string> $roles
     */
    public function syncRoles(array $roles): void
    {
        $this->roles = [];
        foreach ($roles as $role) {
            $this->assignRole($role);
        }
    }

    // --- Domain Events ---

    protected function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function releaseEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    public function hasEvents(): bool
    {
        return !empty($this->domainEvents);
    }

    private function touch(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }
}
