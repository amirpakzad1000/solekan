<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Application\Services;

use Illuminate\Cache\RateLimiter as LaravelRateLimiter;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Studiobarg\Form\Application\Services\FormSubmissionRateLimiter;
use Studiobarg\Form\Domain\Exceptions\RateLimitExceededException;

class FormSubmissionRateLimiterTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private LaravelRateLimiter $limiterMock;
    private FormSubmissionRateLimiter $rateLimiter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->limiterMock = Mockery::mock(LaravelRateLimiter::class);
        $this->rateLimiter = new FormSubmissionRateLimiter($this->limiterMock);
    }

    public function test_check_passes_when_attempts_within_limit(): void
    {
        $this->limiterMock
            ->shouldReceive('tooManyAttempts')
            ->once()
            ->with('form-submission:127.0.0.1:form-1', 5)
            ->andReturn(false);

        $this->rateLimiter->check('127.0.0.1', 'form-1');
        $this->assertTrue(true);
    }

    public function test_check_throws_rate_limit_exceeded_exception_when_blocked(): void
    {
        $this->limiterMock
            ->shouldReceive('tooManyAttempts')
            ->once()
            ->with('form-submission:127.0.0.1:form-1', 5)
            ->andReturn(true);

        $this->limiterMock
            ->shouldReceive('availableIn')
            ->once()
            ->with('form-submission:127.0.0.1:form-1')
            ->andReturn(120);

        $this->expectException(RateLimitExceededException::class);
        $this->expectExceptionMessage('Too many attempts. Rate limit exceeded.');

        try {
            $this->rateLimiter->check('127.0.0.1', 'form-1');
        } catch (RateLimitExceededException $e) {
            $this->assertSame(120, $e->availableInSeconds);
            throw $e;
        }
    }

    public function test_hit_records_attempt(): void
    {
        $this->limiterMock
            ->shouldReceive('hit')
            ->once()
            ->with('form-submission:127.0.0.1:form-1', 3600);

        $this->rateLimiter->hit('127.0.0.1', 'form-1');
        $this->assertTrue(true);
    }

    public function test_clear_resets_attempts(): void
    {
        $this->limiterMock
            ->shouldReceive('clear')
            ->once()
            ->with('form-submission:127.0.0.1:form-1');

        $this->rateLimiter->clear('127.0.0.1', 'form-1');
        $this->assertTrue(true);
    }
}

