<?php

namespace Studiobarg\Article\tests\Unit;

use Eventing\Contracts\EventBusInterface;
use InvalidArgumentException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Article\Application\Handlers\UpdateArticleHandler;
use Studiobarg\Article\Domain\Interfaces\ArticleRepositoryInterface;
use Studiobarg\Common\Application\Bus\CommandInterface;

class UpdateArticleHandlerTypeGuardTest extends TestCase
{
    #[Test]
    public function it_throws_for_invalid_command_type(): void
    {
        $repository = Mockery::mock(ArticleRepositoryInterface::class);
        $eventBus = Mockery::mock(EventBusInterface::class);
        $handler = new UpdateArticleHandler($repository, $eventBus);

        $wrongCommand = new class implements CommandInterface {
            public function toArray(): array
            {
                return [];
            }
        };

        $this->expectException(InvalidArgumentException::class);

        $handler->handle($wrongCommand);
    }
}
