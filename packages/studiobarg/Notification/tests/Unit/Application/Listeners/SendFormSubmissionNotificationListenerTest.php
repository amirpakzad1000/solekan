<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Application\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Application\Listeners\SendFormSubmissionNotificationListener;

final class SendFormSubmissionNotificationListenerTest extends TestCase
{
    public function test_listener_implements_should_queue(): void
    {
        $listener = new SendFormSubmissionNotificationListener();
        $this->assertInstanceOf(ShouldQueue::class, $listener);
        $this->assertSame(3, $listener->tries);
        $this->assertSame(60, $listener->timeout);
    }
}

