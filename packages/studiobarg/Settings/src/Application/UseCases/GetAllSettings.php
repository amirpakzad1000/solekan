<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;
use Studiobarg\Settings\Domain\Services\SettingDomainService;

final class GetAllSettings
{
    public function __construct(
        private readonly SettingRepositoryInterface $repository,
        private readonly SettingDomainService $domainService
    ) {}

    public function handle(): array
    {
        $settings = $this->repository->findAll();
        $result = [];

        foreach ($settings as $setting) {
            $group = $setting->getGroup();
            $result[$group][$setting->getKey()] = [
                'value' => $this->domainService->castValue($setting->getValue(), $setting->getType()),
                'type' => $setting->getType()->value,
                'autoload' => $setting->isAutoload(),
            ];
        }

        return $result;
    }
}
