<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Exceptions;

/**
 * Invalid Media Exception
 * 
 * Domain exception thrown when media validation fails.
 */
class InvalidMediaException extends \Exception
{
    public static function invalidFileType(string $mimeType): self
    {
        return new self("File type {$mimeType} is not allowed");
    }

    public static function fileSizeExceeded(int $size, int $maxSize): self
    {
        $maxSizeMB = round($maxSize / (1024 * 1024), 2);
        return new self("File size ({$size} bytes) exceeds maximum allowed size of {$maxSizeMB}MB");
    }

    public static function fileNotFound(string $path): self
    {
        return new self("Media file not found at path: {$path}");
    }

    public static function invalidCollection(string $collection): self
    {
        return new self("Invalid media collection: {$collection}");
    }

    public static function mimeMismatch(string $claimedExtension, string $detectedMime): self
    {
        return new self(
            "Security violation: binary signature ({$detectedMime}) does not match the extension (.{$claimedExtension})."
        );
    }

    public static function disguisedMalware(string $reason): self
    {
        return new self("Security violation: disguised executable or malformed binary detected. {$reason}");
    }

    public static function dangerousExtension(string $extension): self
    {
        return new self("Security violation: dangerous or blocked file extension: .{$extension}");
    }

    public static function maliciousPayloadDetected(string $threatType, string $details = ''): self
    {
        $message = "Security alert: malicious script payload detected ({$threatType})";
        if ($details !== '') {
            $message .= ": {$details}";
        }
        return new self($message);
    }

    public static function invalidSvgStructure(string $reason): self
    {
        return new self("Security violation: SVG contains forbidden active script or XML entity: {$reason}");
    }

    public static function dimensionsExceeded(int $width, int $height, int $maxWidth, int $maxHeight): self
    {
        return new self(
            "Image dimensions ({$width}x{$height}) exceed maximum allowed dimensions of {$maxWidth}x{$maxHeight}"
        );
    }

    public static function invalidSeoMetadata(string $field, string $reason): self
    {
        return new self("Invalid SEO metadata for [{$field}]: {$reason}");
    }
}
