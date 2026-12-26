<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Commands;

use Studiobarg\Media\Application\DTOs\DeleteMediaDTO;

final class DeleteMediaCommand
{
    public readonly string $mediaId;

    public function __construct(string|DeleteMediaDTO $mediaId)
    {
        $this->mediaId = $mediaId instanceof DeleteMediaDTO ? $mediaId->mediaId : (string) $mediaId;
    }
}
