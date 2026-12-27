<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\DTOs;

use Studiobarg\Settings\Domain\Enums\SettingType;

final readonly class SettingDTO
{
    public function __construct(
        public string $key,
        public mixed $value,
        public SettingType $type,
        public string $group,
        public bool $autoload = false,
        public ?string $id = null,
        public bool $isTranslatable = false,
        public ?string $updatedBy = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            key: (string) $data['key'],
            value: $data['value'] ?? null,
            type: is_string($data['type'])
                ? SettingType::fromString($data['type'])
                : $data['type'],
            group: (string) $data['group'],
            autoload: (bool) ($data['autoload'] ?? false),
            id: isset($data['id']) ? (string) $data['id'] : null,
            isTranslatable: (bool) ($data['is_translatable'] ?? false),
            updatedBy: isset($data['updated_by']) ? (string) $data['updated_by'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'value' => $this->value,
            'type' => $this->type->value,
            'group' => $this->group,
            'autoload' => $this->autoload,
            'is_translatable' => $this->isTranslatable,
            'updated_by' => $this->updatedBy,
        ];
    }
}
