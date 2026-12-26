<?php

declare(strict_types=1);

namespace Studiobarg\RolePermission\Domain\ValueObjects;

/**
 * AuthContext Value Object
 *
 * Represents the authentication context (domain/guard) for single-domain system.
 * This ensures roles and permissions are context-aware (main vs admin context).
 *
 * Context types:
 * - MAIN: Main front-end context (default)
 * - ADMIN: Admin panel context
 */
final class AuthContext
{
    // Context type constants
    public const TYPE_MAIN  = 'main';
    public const TYPE_ADMIN = 'admin';

    // Valid context types
    private const VALID_TYPES = [
        self::TYPE_MAIN,
        self::TYPE_ADMIN,
    ];

    private string  $type;
    private string  $guardName;
    private ?string $domain = null;

    /**
     * Private constructor — use factory methods.
     */
    private function __construct(
        string  $type,
        string  $guardName,
        ?string $domain = null,
    ) {
        $this->validateType($type);
        $this->validateGuardName($guardName);

        $this->type      = $type;
        $this->guardName = $guardName;
        $this->domain    = $domain;
    }

    /**
     * Create AuthContext from explicit values.
     *
     * @param string      $type Context type (main, admin)
     * @param string      $guardName Guard name (web, api, etc.)
     * @param string|null $domain Optional domain name.
     * @return self
     */
    public static function create(
        string  $type,
        string  $guardName,
        ?string $domain = null,
    ): self {
        return new self($type, $guardName, $domain);
    }

    /**
     * Default context (main/web).
     *
     * @return self
     */
    public static function default(): self
    {
        return new self(self::TYPE_MAIN, 'web');
    }

    /**
     * Create context from guard only (defaults to MAIN type).
     *
     * @param string $guardName
     * @return self
     */
    public static function fromGuard(string $guardName): self
    {
        return new self(self::TYPE_MAIN, $guardName);
    }

    /**
     * Create context from request data.
     *
     * @param string      $guardName
     * @param string|null $domain
     * @param string      $type
     * @return self
     */
    public static function fromRequest(
        string  $guardName = 'web',
        ?string $domain = null,
        string  $type = self::TYPE_MAIN,
    ): self {
        return new self($type, $guardName, $domain);
    }

    /** Getters **/

    public function getType(): string
    {
        return $this->type;
    }

    public function getGuardName(): string
    {
        return $this->guardName;
    }

    public function getDomain(): ?string
    {
        return $this->domain;
    }

    public function isMain(): bool
    {
        return $this->type === self::TYPE_MAIN;
    }

    public function isAdmin(): bool
    {
        return $this->type === self::TYPE_ADMIN;
    }

    /**
     * Equality check between contexts.
     */
    public function equals(AuthContext $other): bool
    {
        return $this->type      === $other->type
            && $this->guardName === $other->guardName
            && $this->domain    === $other->domain;
    }

    /**
     * Unique key for caching/isolation.
     */
    public function getKey(): string
    {
        return "{$this->type}:{$this->guardName}";
    }

    /**
     * Array representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type'       => $this->type,
            'guard_name' => $this->guardName,
            'domain'     => $this->domain,
        ];
    }

    public function __toString(): string
    {
        return $this->getKey();
    }

    /** Validation **/

    private function validateType(string $type): void
    {
        if (!in_array($type, self::VALID_TYPES, true)) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid context type: %s. Valid types are: %s',
                $type,
                implode(', ', self::VALID_TYPES)
            ));
        }
    }

    private function validateGuardName(string $guardName): void
    {
        if (empty(trim($guardName))) {
            throw new \InvalidArgumentException('Guard name cannot be empty.');
        }
    }
}
