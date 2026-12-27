<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\UseCases;

use Studiobarg\Settings\Application\DTOs\HomepageBlockSettingsDTO;
use Studiobarg\Settings\Domain\Repositories\SettingRepositoryInterface;

/**
 * Returns persisted homepage block settings (blocks A, B, C) for ProxyService and Settings UI.
 */
final class GetHomepageBlockSettings
{
    public function __construct(
        private readonly SettingRepositoryInterface $repository
    ) {
    }

    public function handle(): HomepageBlockSettingsDTO
    {
        $settings = $this->repository->findByGroup('homepage');
        $group = [];
        foreach ($settings as $setting) {
            $key = $setting->getKey();
            $group[$key] = [
                'value' => $setting->getValue(),
                'type' => $setting->getType()->value,
            ];
        }

        return HomepageBlockSettingsDTO::fromSettingsGroup($group);
    }
}
