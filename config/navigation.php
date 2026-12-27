<?php

declare(strict_types=1);

return [
    // Host applications may bind their own implementation of the layout strategy.
    'persistence' => ['enabled' => false],
    'admin' => [
        'enabled' => false,
        'prefix' => 'admin/navigation',
        'locales' => ['en', 'fa'],
        'persistence' => ['enabled' => true],
    ],
    'layout_strategy' => \Studiobarg\Navigation\Application\Layout\SequentialBalancedLayout::class,
];
