<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Infrastructure\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Studiobarg\Notification\Infrastructure\Jobs\SendNotificationJob;
use Studiobarg\Notification\Infrastructure\Jobs\SendOtpSmsJob;
use Studiobarg\Notification\Infrastructure\Jobs\SendPasswordChangedNotificationJob;
use Studiobarg\Notification\Infrastructure\Jobs\SendWelcomeEmailJob;
use Studiobarg\Notification\Infrastructure\Mail\FormSubmissionMail;

final class NotificationJobsQueuedTest extends TestCase
{
    public function test_all_communication_jobs_implement_should_queue(): void
    {
        $jobs = [
            SendOtpSmsJob::class,
            SendWelcomeEmailJob::class,
            SendPasswordChangedNotificationJob::class,
            SendNotificationJob::class,
            FormSubmissionMail::class,
        ];

        foreach ($jobs as $jobClass) {
            $ref = new ReflectionClass($jobClass);
            $this->assertTrue(
                $ref->implementsInterface(ShouldQueue::class),
                "Job [{$jobClass}] must implement ShouldQueue for asynchronous processing."
            );
        }
    }
}

