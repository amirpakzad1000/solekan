<?php

declare(strict_types=1);

namespace Studiobarg\Service\Application\Contracts;

interface ServiceSectionWriterInterface
{
    /** Save one section; existing ordering remains unchanged. Returns new snapshot token and persisted metadata. */
    public function writeSection(string $serviceId, ?string $sectionId, array $data, string $expectedRevision): array;

    /** Remove exactly one section belonging to the service. */
    public function removeSection(string $serviceId, string $sectionId, string $expectedRevision): array;
}
