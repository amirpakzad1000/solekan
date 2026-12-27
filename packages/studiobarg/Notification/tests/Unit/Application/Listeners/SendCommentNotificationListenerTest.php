<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Application\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Application\Listeners\SendCommentNotificationListener;

final class SendCommentNotificationListenerTest extends TestCase
{
    public function test_listener_implements_should_queue(): void
    {
        $listener = new SendCommentNotificationListener();
        $this->assertInstanceOf(ShouldQueue::class, $listener);
        $this->assertSame(3, $listener->tries);
        $this->assertSame(60, $listener->timeout);
    }

    public function test_handles_comment_events_without_blocking(): void
    {
        $listener = new SendCommentNotificationListener();
        $eventCreated = (object) ['commentId' => (object) ['value' => 'comm-1']];
        $eventApproved = (object) ['commentId' => 'comm-2'];

        $listener->handle($eventCreated);
        $listener->handle($eventApproved);

        $this->assertTrue(true);
    }
}

