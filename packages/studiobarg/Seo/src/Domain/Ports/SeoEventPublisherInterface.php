<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Domain\Ports;

interface SeoEventPublisherInterface
{
    public function publish(object $event): void;
}
