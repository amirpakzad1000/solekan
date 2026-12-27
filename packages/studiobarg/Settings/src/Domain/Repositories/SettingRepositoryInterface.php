<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Domain\Repositories;

use Studiobarg\Settings\Domain\Entities\Setting;

interface SettingRepositoryInterface
{
    public function findByKey(string $key): ?Setting;

    /**
     * @return array<int, Setting>
     */
    public function findAll(): array;

    /**
     * @return array<int, Setting>
     */
    public function findByGroup(string $group): array;

    /**
     * @return array<int, Setting>
     */
    public function findAutoload(): array;

    public function save(Setting $setting): void;

    public function delete(Setting $setting): void;

    public function exists(string $key): bool;
}
