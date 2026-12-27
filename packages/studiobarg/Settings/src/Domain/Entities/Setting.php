<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Entities;

use Studiobarg\Settings\Domain\Enums\SettingType;

final class Setting
{
    private ?string $id = null;

    private function __construct(
        private string $key,
        private mixed $payload,
        private SettingType $type,
        private string $group,
        private bool $isTranslatable = false,
        private bool $autoload = true,
        private ?string $updatedBy = null,
    ) {}

    public static function create(
        string $key,
        mixed $payload,
        SettingType $type,
        string $group,
        bool $isTranslatable = false,
        bool $autoload = true,
        ?string $updatedBy = null,
    ): self {
        return new self($key, $payload, $type, $group, $isTranslatable, $autoload, $updatedBy);
    }

    public static function reconstitute(
        string $id,
        string $key,
        mixed $payload,
        SettingType $type,
        string $group,
        bool $isTranslatable = false,
        bool $autoload = true,
        ?string $updatedBy = null,
    ): self {
        $setting = new self($key, $payload, $type, $group, $isTranslatable, $autoload, $updatedBy);
        $setting->id = $id;

        return $setting;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getGroup(): string
    {
        return $this->group;
    }

    public function getType(): SettingType
    {
        return $this->type;
    }

    public function isTranslatable(): bool
    {
        return $this->isTranslatable;
    }

    public function isAutoload(): bool
    {
        return $this->autoload;
    }

    public function getPayload(): mixed
    {
        return $this->payload;
    }

    public function getUpdatedBy(): ?string
    {
        return $this->updatedBy;
    }

    /**
     * Resolve setting value for the requested or active locale.
     */
    public function getValue(?string $locale = null): mixed
    {
        if ($this->type === SettingType::IMAGE && is_array($this->payload)) {
            return $this->payload['url'] ?? $this->payload['value'] ?? null;
        }

        if ($this->isTranslatable && is_array($this->payload)) {
            $hasApp = function_exists('app') && app()->bound('config');
            $locale = $locale ?: ($hasApp ? (string) app()->getLocale() : 'fa');
            $fallbackLocale = $hasApp ? (string) config('settings.default_locale', config('app.fallback_locale', 'en')) : 'fa';

            if (array_key_exists($locale, $this->payload)) {
                return $this->payload[$locale];
            }

            if (array_key_exists($fallbackLocale, $this->payload)) {
                return $this->payload[$fallbackLocale];
            }

            return $this->payload !== [] ? reset($this->payload) : null;
        }

        if (is_array($this->payload) && array_key_exists('value', $this->payload)) {
            return $this->payload['value'];
        }

        return $this->payload;
    }

    public function updatePayload(mixed $payload): void
    {
        $this->payload = $payload;
    }

    public function updateValue(mixed $value): void
    {
        if ($this->isTranslatable) {
            $this->payload = is_array($value) ? $value : [$value];

            return;
        }

        if (in_array($this->type, [SettingType::JSON, SettingType::IMAGE], true)) {
            $this->payload = $value;

            return;
        }

        $this->payload = ['value' => $value];
    }

    public function updateType(SettingType $type): void
    {
        $this->type = $type;
    }

    public function updateGroup(string $group): void
    {
        $this->group = $group;
    }

    public function setTranslatable(bool $isTranslatable): void
    {
        $this->isTranslatable = $isTranslatable;
    }

    public function setAutoload(bool $autoload): void
    {
        $this->autoload = $autoload;
    }

    public function setUpdatedBy(?string $updatedBy): void
    {
        $this->updatedBy = $updatedBy;
    }
}
