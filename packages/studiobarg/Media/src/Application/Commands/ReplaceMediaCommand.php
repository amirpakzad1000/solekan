<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Commands;

use Illuminate\Http\UploadedFile;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;

final class ReplaceMediaCommand
{
    public function __construct(
        public readonly string        $oldMediaId,
        public readonly UploadedFile  $newFile,
        public readonly MediaContext  $context,
    ) {}
}
