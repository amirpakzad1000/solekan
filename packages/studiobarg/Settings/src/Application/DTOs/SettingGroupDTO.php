<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Application\DTOs;

final readonly class SettingGroupDTO
{
    /**
     * @param array<string, SettingDTO> $settings
     */
    public function __construct(
        public string $group,
        public array $settings
    ) {
    }

    public static function fromArray(string $group, array $settings): self
    {
        $settingDTOs = [];
        foreach ($settings as $key => $setting) {
            if ($setting instanceof SettingDTO) {
                $settingDTOs[$key] = $setting;
            } else {
                $settingDTOs[$key] = SettingDTO::fromArray(
                    array_merge($setting, ['key' => $key])
                );
            }
        }

        return new self($group, $settingDTOs);
    }

    public function toArray(): array
    {
        $result = [];
        foreach ($this->settings as $key => $setting) {
            $result[$key] = $setting->toArray();
        }
        return $result;
    }

    public function getValues(): array
    {
        $result = [];
        foreach ($this->settings as $key => $setting) {
            $result[$key] = $setting->value;
        }
        return $result;
    }
}

