<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Repositories;

use Studiobarg\Notification\Domain\Entities\NotificationTemplate;

interface TemplateRepositoryInterface
{
    public function save(NotificationTemplate $template): void;

    public function findById(string $id): ?NotificationTemplate;

    public function findByCode(string $code): ?NotificationTemplate;

    public function findActiveByCode(string $code): ?NotificationTemplate;

    /**
     * @return list<NotificationTemplate>
     */
    public function all(): array;

    public function delete(string $id): void;
}
