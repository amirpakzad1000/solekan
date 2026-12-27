<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use DomainException;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;

final class DeleteSetting
{
    public function __construct(
        private readonly SettingRepositoryInterface $repository,
        private readonly SyncSettingsCache $syncSettingsCache
    ) {}

    public function handle(string $key): void
    {
        $setting = $this->repository->findByKey($key);

        if ($setting === null) {
            throw new DomainException("Setting with key '{$key}' not found");
        }

        $group = $setting->getGroup();
        $this->repository->delete($setting);
        $this->syncSettingsCache->handle($key, $group);
    }
}
