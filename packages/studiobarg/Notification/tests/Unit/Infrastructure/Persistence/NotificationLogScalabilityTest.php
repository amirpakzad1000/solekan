<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Infrastructure\Persistence;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Studiobarg\Notification\Domain\Repositories\NotificationLogRepositoryInterface;
use Studiobarg\Notification\Infrastructure\Persistence\EloquentNotificationLogRepository;

final class NotificationLogScalabilityTest extends TestCase
{
    public function test_notification_log_repository_implements_scalable_cursor_methods(): void
    {
        $interfaceRef = new ReflectionClass(NotificationLogRepositoryInterface::class);
        $repoRef = new ReflectionClass(EloquentNotificationLogRepository::class);

        $this->assertTrue(
            $interfaceRef->hasMethod('cursorPaginate'),
            'NotificationLogRepositoryInterface must declare cursorPaginate for O(1) keyset pagination.'
        );

        $this->assertTrue(
            $interfaceRef->hasMethod('chunkById'),
            'NotificationLogRepositoryInterface must declare chunkById for constant-time indexed batching.'
        );

        $this->assertTrue(
            $repoRef->implementsInterface(NotificationLogRepositoryInterface::class),
            'EloquentNotificationLogRepository must implement NotificationLogRepositoryInterface.'
        );

        $cursorMethod = $repoRef->getMethod('cursorPaginate');
        $this->assertSame(
            'Illuminate\Contracts\Pagination\CursorPaginator',
            (string) $cursorMethod->getReturnType(),
            'cursorPaginate must return an Illuminate\Contracts\Pagination\CursorPaginator'
        );
    }
}

