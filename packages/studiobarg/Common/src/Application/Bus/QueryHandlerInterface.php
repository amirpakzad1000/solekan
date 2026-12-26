<?php

declare(strict_types=1);

namespace Studiobarg\Common\Application\Bus;

interface QueryHandlerInterface
{
    public function handle(QueryInterface $query): mixed;
}
