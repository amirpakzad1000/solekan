<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use Studiobarg\Settings\Application\DTOs\SettingDTO;
use Studiobarg\Settings\Domain\Entities\Setting;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;

final class StoreSetting
{
    public function __construct(
        private readonly SettingRepositoryInterface $repository,
        private readonly SettingDomainService $domainService,
        private readonly SyncSettingsCache $syncSettingsCache,
    ) {}

    public function handle(SettingDTO $dto): Setting
    {
        $setting = $this->repository->findByKey($dto->key);
        $casted = $dto->isTranslatable
            ? array_map(fn ($value) => $this->domainService->sanitizeValue($value, $dto->type), is_array($dto->value) ? $dto->value : [app()->getLocale() => $dto->value])
            : ($dto->type->value === 'image' ? $dto->value : $this->domainService->sanitizeValue($dto->value, $dto->type));

        if ($setting === null) {
            $payload = $dto->isTranslatable
                ? (is_array($casted) ? $casted : [$casted])
                : (in_array($dto->type->value, ['json', 'image'], true) ? $casted : ['value' => $casted]);

            $setting = Setting::create(
                key: $dto->key,
                payload: $payload,
                type: $dto->type,
                group: $dto->group,
                isTranslatable: $dto->isTranslatable,
                autoload: $dto->autoload,
                updatedBy: $dto->updatedBy,
            );
        } else {
            $setting->updateType($dto->type);
            $setting->setTranslatable($dto->isTranslatable);
            $setting->updateGroup($dto->group);
            $setting->setAutoload($dto->autoload);
            $setting->updateValue($casted);
            if ($dto->updatedBy !== null) {
                $setting->setUpdatedBy($dto->updatedBy);
            }
        }

        $this->repository->save($setting);
        $this->syncSettingsCache->handle($setting->getKey(), $setting->getGroup());

        return $setting;
    }
}
