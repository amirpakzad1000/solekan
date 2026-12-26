<?php

declare(strict_types=1);

namespace Studiobarg\Media\Application\Commands;

use Illuminate\Http\UploadedFile;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;

/**
 * CQRS upload command.
 * Carry the raw UploadedFile + fully-resolved MediaContext.
 * No Spatie or Eloquent references here.
 */
final class UploadMediaCommand
{
    public function __construct(
        public readonly UploadedFile  $file,
        public readonly MediaContext  $context,
    ) {}
}
