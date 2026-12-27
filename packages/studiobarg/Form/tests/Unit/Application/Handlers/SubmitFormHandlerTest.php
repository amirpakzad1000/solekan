<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Application\Handlers;

use Illuminate\Support\Facades\Event;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Studiobarg\Form\Application\Commands\SubmitFormCommand;
use Studiobarg\Form\Application\Handlers\SubmitFormHandler;
use Studiobarg\Form\Application\Services\FormPayloadValidator;
use Studiobarg\Form\Application\Services\FormSubmissionRateLimiter;
use Studiobarg\Form\Domain\Events\FormSubmitted;
use Studiobarg\Form\Domain\Exceptions\FormNotFoundException;
use Studiobarg\Form\Domain\Exceptions\RateLimitExceededException;
use Studiobarg\Form\Domain\Exceptions\SpamDetectedException;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;
use Tests\TestCase;

class SubmitFormHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private FormCacheRepositoryInterface $cacheRepoMock;
    private FormSubmissionRateLimiter $rateLimiterMock;
    private FormPayloadValidator $payloadValidatorMock;
    private SubmitFormHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheRepoMock = Mockery::mock(FormCacheRepositoryInterface::class);
        $this->rateLimiterMock = Mockery::mock(FormSubmissionRateLimiter::class);
        $this->payloadValidatorMock = Mockery::mock(FormPayloadValidator::class);

        $this->handler = new SubmitFormHandler(
            $this->cacheRepoMock,
            $this->rateLimiterMock,
            $this->payloadValidatorMock
        );
    }

    public function test_throws_form_not_found_when_form_does_not_exist(): void
    {
        $this->cacheRepoMock
            ->shouldReceive('getBySlug')
            ->once()
            ->with('non-existent', 'fa')
            ->andReturn(null);

        $command = new SubmitFormCommand('non-existent', [], [], '127.0.0.1', null, null, 'fa');

        $this->expectException(FormNotFoundException::class);
        $this->handler->handle($command);
    }

    public function test_honeypot_throws_spam_detected_exception_synchronously(): void
    {
        $mockForm = new EloquentForm();
        $mockForm->id = 'form-123';
        $mockForm->slug = 'contact';

        $this->cacheRepoMock
            ->shouldReceive('getBySlug')
            ->once()
            ->with('contact', 'fa')
            ->andReturn($mockForm);

        // Honeypot field filled
        $command = new SubmitFormCommand(
            'contact',
            ['website_url' => 'http://spam-bot.xyz'],
            [],
            '127.0.0.1',
            null,
            null,
            'fa'
        );

        // Rate limiter and validator should NOT even be called!
        $this->rateLimiterMock->shouldNotReceive('check');
        $this->payloadValidatorMock->shouldNotReceive('validateAndProcess');

        $this->expectException(SpamDetectedException::class);
        $this->handler->handle($command);
    }

    public function test_rate_limiter_blocks_before_validation_or_persistence(): void
    {
        $mockForm = new EloquentForm();
        $mockForm->id = 'form-123';
        $mockForm->slug = 'contact';

        $this->cacheRepoMock
            ->shouldReceive('getBySlug')
            ->once()
            ->with('contact', 'fa')
            ->andReturn($mockForm);

        $this->rateLimiterMock
            ->shouldReceive('check')
            ->once()
            ->with('1.2.3.4', 'form-123')
            ->andThrow(new RateLimitExceededException(60));

        $this->payloadValidatorMock->shouldNotReceive('validateAndProcess');

        $command = new SubmitFormCommand('contact', ['name' => 'Alice'], [], '1.2.3.4', null, null, 'fa');

        $this->expectException(RateLimitExceededException::class);
        $this->handler->handle($command);
    }
}

