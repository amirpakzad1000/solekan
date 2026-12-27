<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\DTOs;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Decoupled Data Transfer Object representing a notification recipient.
 * Eliminates direct dependencies on specific User models or tables.
 */
final readonly class RecipientDTO
{
    /**
     * @param array<string, bool> $channelPreferences
     */
    public function __construct(
        public string $id,
        public string $name = '',
        public ?string $email = null,
        public ?string $mobile = null,
        public array $channelPreferences = [],
    ) {}

    public static function fromAuthenticatable(Authenticatable $user): self
    {
        $id = (string) $user->getAuthIdentifier();
        $name = isset($user->name) && is_string($user->name) ? $user->name : '';
        $email = isset($user->email) && is_string($user->email) ? $user->email : null;
        $mobile = isset($user->mobile) && is_string($user->mobile) ? $user->mobile : null;

        return new self(
            id: $id,
            name: $name,
            email: $email,
            mobile: $mobile,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? $data['user_id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            email: isset($data['email']) ? (string) $data['email'] : null,
            mobile: isset($data['mobile']) ? (string) $data['mobile'] : null,
            channelPreferences: is_array($data['channel_preferences'] ?? null)
                ? $data['channel_preferences']
                : [],
        );
    }

    /**
     * @return array{id: string, name: string, email: ?string, mobile: ?string, channel_preferences: array<string, bool>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'channel_preferences' => $this->channelPreferences,
        ];
    }
}
