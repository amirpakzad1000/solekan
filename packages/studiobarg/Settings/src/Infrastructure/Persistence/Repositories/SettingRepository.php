<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Infrastructure\Persistence\Repositories;

use Illuminate\Support\Str;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;
use Studiobarg\Settings\Infrastructure\Persistence\Models\SettingModel;

final class SettingRepository implements SettingRepositoryInterface
{
    public function __construct(
        private readonly SettingDomainService $domainService = new SettingDomainService(),
    ) {}

    public function findByKey(string $key): ?Setting
    {
        $model = SettingModel::where('key', $key)->first();

        if ($model === null && str_contains($key, '.')) {
            [$group, $subKey] = explode('.', $key, 2);
            if ($group !== '' && $subKey !== '') {
                $model = SettingModel::where('group', $group)
                    ->where('key', $subKey)
                    ->first();
            }
        }

        return $model?->toDomainEntity();
    }

    public function findAll(): array
    {
        $models = SettingModel::orderBy('group')->orderBy('key')->get();

        return $models->map(fn (SettingModel $model): Setting => $model->toDomainEntity())->all();
    }

    public function findByGroup(string $group): array
    {
        $models = SettingModel::where('group', $group)->orderBy('key')->get();

        return $models->map(fn (SettingModel $model): Setting => $model->toDomainEntity())->all();
    }

    public function findAutoload(): array
    {
        $models = SettingModel::where('autoload', true)->get();

        return $models->map(fn (SettingModel $model): Setting => $model->toDomainEntity())->all();
    }

    public function save(Setting $setting): void
    {
        $existing = SettingModel::where('key', $setting->getKey())->first();

        if ($existing === null) {
            SettingModel::create([
                'id' => $setting->getId() ?: strtolower((string) Str::ulid()),
                'key' => $setting->getKey(),
                'group' => $setting->getGroup(),
                'type' => $setting->getType()->value,
                'is_translatable' => $setting->isTranslatable(),
                'autoload' => $setting->isAutoload(),
                'payload' => $setting->getPayload(),
                'updated_by' => $setting->getUpdatedBy(),
            ]);

            return;
        }

        $existing->update([
            'group' => $setting->getGroup(),
            'type' => $setting->getType()->value,
            'is_translatable' => $setting->isTranslatable(),
                'autoload' => $setting->isAutoload(),
            'payload' => $setting->getPayload(),
            'updated_by' => $setting->getUpdatedBy(),
        ]);
    }

    public function delete(Setting $setting): void
    {
        SettingModel::where('key', $setting->getKey())->first()?->delete();
    }

    public function exists(string $key): bool
    {
        return SettingModel::where('key', $key)->exists();
    }
}
