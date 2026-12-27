<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Enums\SettingType;
use Studiobarg\Settings\Domain\Ports\SettingsMediaPortInterface;

final class SettingModel extends Model
{
    protected $table = 'settings';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'group',
        'key',
        'type',
        'is_translatable',
        'autoload',
        'payload',
        'updated_by',
    ];

    protected $casts = [
        'is_translatable' => 'boolean',
        'autoload' => 'boolean',
        'payload' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->id)) {
                $model->id = strtolower((string) Str::ulid());
            }
        });

        $invalidate = static function (self $model): void {
            $cache = app(\Studiobarg\Settings\Application\Contracts\SettingCacheInterface::class);
            $cache->refresh();
            if ($model->getConnection()->transactionLevel() > 0) {
                $model->getConnection()->afterCommit(static fn () => app(\Studiobarg\Settings\Application\Contracts\SettingCacheInterface::class)->refresh());
            }
        };
        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function getTypeEnum(): SettingType
    {
        return SettingType::fromString((string) $this->type);
    }

    public function toDomainEntity(): Setting
    {
        return Setting::reconstitute(
            id: (string) $this->id,
            key: (string) $this->key,
            payload: $this->payload,
            type: $this->getTypeEnum(),
            group: (string) $this->group,
            isTranslatable: (bool) $this->is_translatable,
            autoload: (bool) ($this->autoload ?? true),
            updatedBy: $this->updated_by !== null ? (string) $this->updated_by : null,
        );
    }

    /**
     * Resolve the runtime value of the setting.
     */
    public function getValue(?string $locale = null): mixed
    {
        $type = $this->getTypeEnum();

        if ($type === SettingType::IMAGE) {
            if (function_exists('app') && app()->bound(SettingsMediaPortInterface::class)) {
                return app(SettingsMediaPortInterface::class)->resolveUrl($this->toDomainEntity());
            }

            if (is_array($this->payload)) {
                return $this->payload['url'] ?? $this->payload['value'] ?? null;
            }

            return $this->payload;
        }

        if ($this->is_translatable) {
            $locale = $locale ?: (function_exists('app') ? app()->getLocale() : 'fa');
            $fallbackLocale = function_exists('config') ? (string) config('settings.default_locale', config('app.fallback_locale', 'en')) : 'fa';
            $payload = is_array($this->payload) ? $this->payload : [];

            return $payload[$locale]
                ?? $payload[$fallbackLocale]
                ?? ($payload !== [] ? reset($payload) : null);
        }

        if (is_array($this->payload)) {
            if (array_key_exists('value', $this->payload)) {
                return $this->payload['value'];
            }

            return $this->payload;
        }

        return $this->payload;
    }

    public function getValueAttribute(): mixed
    {
        return $this->getValue();
    }
}
