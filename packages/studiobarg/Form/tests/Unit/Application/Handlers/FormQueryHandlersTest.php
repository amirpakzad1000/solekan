<?php

declare(strict_types=1);

namespace Studiobarg\Form\Tests\Unit\Application\Handlers;

use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Studiobarg\Form\Application\Handlers\GetFormByIdHandler;
use Studiobarg\Form\Application\Handlers\GetFormBySlugHandler;
use Studiobarg\Form\Application\Queries\GetFormByIdQuery;
use Studiobarg\Form\Application\Queries\GetFormBySlugQuery;
use Studiobarg\Form\Domain\Repositories\FormCacheRepositoryInterface;
use Studiobarg\Form\Infrastructure\Persistence\Eloquent\Models\EloquentForm;

class FormQueryHandlersTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private FormCacheRepositoryInterface $cacheRepo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheRepo = Mockery::mock(FormCacheRepositoryInterface::class);
    }

    public function test_get_form_by_slug_handler_delegates_to_cache_repository(): void
    {
        $mockForm = new EloquentForm();
        $mockForm->name = 'Contact';
        $mockForm->slug = 'contact-us';

        $this->cacheRepo
            ->shouldReceive('getBySlug')
            ->once()
            ->with('contact-us', 'fa')
            ->andReturn($mockForm);

        $handler = new GetFormBySlugHandler($this->cacheRepo);
        $query = new GetFormBySlugQuery('contact-us', 'fa');

        $result = $handler->handle($query);

        $this->assertSame($mockForm, $result);
    }

    public function test_get_form_by_slug_handler_throws_on_wrong_query_type(): void
    {
        $handler = new GetFormBySlugHandler($this->cacheRepo);
        $wrongQuery = new \stdClass();

        $this->expectException(InvalidArgumentException::class);
        $handler->handle($wrongQuery);
    }

    public function test_get_form_by_id_handler_delegates_to_cache_repository(): void
    {
        $mockForm = new EloquentForm();
        $mockForm->id = '01JABCDEF1234567890';
        $mockForm->name = 'Feedback';

        $this->cacheRepo
            ->shouldReceive('getById')
            ->once()
            ->with('01JABCDEF1234567890')
            ->andReturn($mockForm);

        $handler = new GetFormByIdHandler($this->cacheRepo);
        $query = new GetFormByIdQuery('01JABCDEF1234567890');

        $result = $handler->handle($query);

        $this->assertSame($mockForm, $result);
    }

    public function test_get_form_by_id_handler_throws_on_wrong_query_type(): void
    {
        $handler = new GetFormByIdHandler($this->cacheRepo);
        $wrongQuery = new \stdClass();

        $this->expectException(InvalidArgumentException::class);
        $handler->handle($wrongQuery);
    }
}

