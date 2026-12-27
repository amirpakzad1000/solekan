<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Contracts;

/** Read-only projection. Service knows selected IDs, not Team models. */
interface ServiceTeamMembersQueryInterface
{
    /** @return array<string,string> IDs and labels for the authorized admin selector */
    public function options(): array;

    /** @return list<array{id:string,name:string,position:string,image:?string,url:string,social_links:array<string,string>}> */
    public function selected(array $ids, string $locale): array;
}
