<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Infrastructure\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider;
use Studiobarg\Portfolio\Application\Listeners\InvalidatePortfolioCacheListener;
use Studiobarg\Portfolio\Domain\Events\PortfolioCreated;
use Studiobarg\Portfolio\Domain\Events\PortfolioDeleted;
use Studiobarg\Portfolio\Domain\Events\PortfolioRestored;
use Studiobarg\Portfolio\Domain\Events\PortfolioStatusChanged;
use Studiobarg\Portfolio\Domain\Events\PortfolioUpdated;

class PortfolioEventServiceProvider extends EventServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        PortfolioCreated::class => [InvalidatePortfolioCacheListener::class],
        PortfolioUpdated::class => [InvalidatePortfolioCacheListener::class],
        PortfolioDeleted::class => [InvalidatePortfolioCacheListener::class],
        PortfolioRestored::class => [InvalidatePortfolioCacheListener::class],
        PortfolioStatusChanged::class => [InvalidatePortfolioCacheListener::class],
    ];
}
