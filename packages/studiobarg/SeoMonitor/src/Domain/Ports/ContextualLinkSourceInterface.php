<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Domain\Ports;

use Studiobarg\SeoMonitor\Application\DTOs\ContextualLinkPage;

interface ContextualLinkSourceInterface
{
    /** @return array{pages:list<ContextualLinkPage>, coverage:array, warnings:list<string>, tags:array<string,list<string>>} */
    public function inventory(int $limit): array;

    /** @param list<string> $paths
     * @return list<array{path:string,state:string}>
     */
    public function inspectArticlePaths(array $paths): array;
}
