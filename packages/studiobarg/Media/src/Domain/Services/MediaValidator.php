<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Services;

use Illuminate\Http\UploadedFile;
use Studiobarg\Media\Domain\Exceptions\InvalidMediaException;
use Studiobarg\Media\Domain\ValueObjects\MediaSize;
use Studiobarg\Media\Domain\ValueObjects\MediaType;

/**
 * Enterprise Media Validator Service
 * 
 * Performs deep security binary inspection (magic bytes & MIME sniffing),
 * extension-to-MIME consistency validation, disguised web shell / polyglot detection,
 * ImageTragick / XXE prevention, and image decompression bomb defense.
 */
class MediaValidator
{
    /**
     * Allowed MIME types by category
     */
    private const ALLOWED_MIME_TYPES = [
        MediaType::TYPE_IMAGE => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/avif',
            'image/svg+xml',
        ],
        MediaType::TYPE_VIDEO => [
            'video/mp4',
            'video/quicktime',
            'video/x-msvideo',
            'video/webm',
        ],
        MediaType::TYPE_AUDIO => [
            'audio/mpeg',
            'audio/wav',
            'audio/ogg',
            'audio/aac',
        ],
        MediaType::TYPE_DOCUMENT => [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain',
        ],
    ];

    /**
     * Whitelist mapping of MIME type to valid file extensions.
     */
    private const MIME_TO_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp'],
        'image/png' => ['png'],
        'image/gif' => ['gif'],
        'image/webp' => ['webp'],
        'image/avif' => ['avif'],
        'image/svg+xml' => ['svg'],
        'video/mp4' => ['mp4'],
        'video/quicktime' => ['mov'],
        'video/x-msvideo' => ['avi'],
        'video/webm' => ['webm'],
        'audio/mpeg' => ['mp3'],
        'audio/wav' => ['wav'],
        'audio/ogg' => ['ogg'],
        'audio/aac' => ['aac'],
        'application/pdf' => ['pdf'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.ms-excel' => ['xls'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'text/plain' => ['txt'],
    ];

    /**
     * Dangerous executable extensions that are strictly forbidden in any part of the filename.
     */
    private const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'phar',
        'exe', 'dll', 'so', 'bin', 'sh', 'bash', 'cmd', 'bat', 'ps1',
        'vbs', 'com', 'scr', 'cgi', 'pl', 'py', 'asp', 'aspx', 'jsp',
        'jspx', 'shtml', 'htaccess', 'htpasswd', 'user.ini',
        'html', 'htm', 'xhtml', 'js', 'mjs',
    ];

    /**
     * Maximum file sizes in bytes
     */
    private const MAX_FILE_SIZES = [
        MediaType::TYPE_IMAGE => 10 * 1024 * 1024,   // 10MB
        MediaType::TYPE_VIDEO => 100 * 1024 * 1024,  // 100MB
        MediaType::TYPE_AUDIO => 20 * 1024 * 1024,   // 20MB
        MediaType::TYPE_DOCUMENT => 15 * 1024 * 1024, // 15MB
    ];

    /**
     * Maximum permitted image dimensions (protection against pixel-flood decompression bombs).
     */
    private const MAX_IMAGE_WIDTH = 10000;
    private const MAX_IMAGE_HEIGHT = 10000;
    private const MAX_TOTAL_PIXELS = 50_000_000; // 50 Megapixels

    private bool $allowSvg;

    /**
     * @var array<string, int>
     */
    private array $maxFileSizes;

    public function __construct(?bool $allowSvg = null, ?array $maxFileSizes = null)
    {
        $hasConfig = function_exists('app') && app()->bound('config');

        $this->allowSvg = $allowSvg ?? ($hasConfig ? (bool) config('media.allow_svg', false) : false);
        $configuredSizes = $maxFileSizes ?? ($hasConfig ? (array) config('media.max_file_sizes', []) : []);
        $this->maxFileSizes = array_merge(self::MAX_FILE_SIZES, $configuredSizes);
    }

    /**
     * Validate uploaded file with deep binary inspection and multi-vector security checks.
     * 
     * @throws InvalidMediaException
     */
    public function validate(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw InvalidMediaException::disguisedMalware('Uploaded file failed internal upload validation: ' . $file->getErrorMessage());
        }

        $realPath = $file->getRealPath();
        $path = ($realPath !== false && $realPath !== '') ? $realPath : $file->getPathname();
        if (!$path || !file_exists($path) || !is_readable($path)) {
            throw InvalidMediaException::fileNotFound($path ?: $file->getClientOriginalName());
        }

        // 1. Filename sanitization & anti-null-byte / anti-double-extension check
        $this->validateFilenameSecurity($file->getClientOriginalName());

        // 2. Deep binary MIME inspection using finfo (never trust client-reported MIME)
        $detectedMime = $this->sniffBinaryMimeType($path);

        // 3. Category & Allowed MIME Validation
        $mediaType = MediaType::fromMimeType($detectedMime);
        if ($detectedMime === 'image/svg+xml' && !$this->allowSvg) {
            throw InvalidMediaException::invalidFileType($detectedMime);
        }

        $allowedMimeTypes = self::ALLOWED_MIME_TYPES[$mediaType->getValue()] ?? [];
        if (!in_array($detectedMime, $allowedMimeTypes, true)) {
            throw InvalidMediaException::invalidFileType($detectedMime);
        }

        // 4. File size check
        $fileSize = $file->getSize();
        $maxSize = $this->maxFileSizes[$mediaType->getValue()] ?? 0;
        $size = MediaSize::fromBytes($fileSize);
        if ($size->exceeds($maxSize)) {
            throw InvalidMediaException::fileSizeExceeded($fileSize, $maxSize);
        }

        // 5. Binary Magic Bytes signature verification
        $this->validateMagicBytes($path, $detectedMime);

        // 6. Extension vs detected MIME consistency check
        $clientExtension = strtolower($file->getClientOriginalExtension());
        $this->validateExtensionMimeConsistency($clientExtension, $detectedMime);

        // 7. Disguised Web Shell / Polyglot / Script Injection scan
        $this->scanForMaliciousPayloads($path, $detectedMime);

        // 8. Specific format security: SVG sanitization / XXE prevention
        if ($detectedMime === 'image/svg+xml') {
            $this->validateSvgSecurity($path);
        }

        // 9. Raster image integrity & Decompression Bomb defense
        if ($mediaType->isImage() && $detectedMime !== 'image/svg+xml') {
            $this->validateRasterImageIntegrity($path);
        }
    }

    /**
     * Validate filename security (null bytes, path traversal, double extension tricks).
     */
    private function validateFilenameSecurity(string $filename): void
    {
        // Detect null bytes
        if (str_contains($filename, "\0") || str_contains($filename, '%00')) {
            throw InvalidMediaException::disguisedMalware('Null-byte character detected in filename.');
        }

        // Path traversal
        if (str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            throw InvalidMediaException::disguisedMalware('Path traversal sequence detected in filename.');
        }

        // Detect dangerous double extensions (e.g. image.php.jpg or script.phtml.png)
        $parts = explode('.', strtolower($filename));
        if (count($parts) > 2) {
            array_shift($parts); // remove base name
            foreach ($parts as $segment) {
                if (in_array($segment, self::DANGEROUS_EXTENSIONS, true)) {
                    throw InvalidMediaException::dangerousExtension($segment);
                }
            }
        } else {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, self::DANGEROUS_EXTENSIONS, true)) {
                throw InvalidMediaException::dangerousExtension($ext);
            }
        }
    }

    /**
     * Sniff true binary MIME type directly from the file buffer via PHP finfo.
     */
    private function sniffBinaryMimeType(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new \RuntimeException('Failed to initialize PHP fileinfo database.');
        }

        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        if ($mime === false || empty($mime)) {
            throw InvalidMediaException::disguisedMalware('Could not identify binary MIME signature.');
        }

        return strtolower($mime);
    }

    /**
     * Verify binary magic bytes matching the detected MIME type.
     */
    private function validateMagicBytes(string $path, string $mimeType): void
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw InvalidMediaException::fileNotFound($path);
        }

        $header = fread($handle, 32);
        fclose($handle);

        if ($header === false || strlen($header) < 4) {
            throw InvalidMediaException::disguisedMalware('File header is truncated or empty.');
        }

        switch ($mimeType) {
            case 'image/jpeg':
                // JPEG starts with FF D8 FF
                if (!str_starts_with($header, "\xFF\xD8\xFF")) {
                    throw InvalidMediaException::disguisedMalware('File claiming to be JPEG lacks valid JPEG SOI marker.');
                }
                break;

            case 'image/png':
                // PNG magic bytes: 89 50 4E 47 0D 0A 1A 0A
                if (!str_starts_with($header, "\x89PNG\r\n\x1a\n")) {
                    throw InvalidMediaException::disguisedMalware('File claiming to be PNG lacks standard PNG magic signature.');
                }
                break;

            case 'image/gif':
                // GIF magic bytes: GIF87a or GIF89a
                if (!str_starts_with($header, "GIF87a") && !str_starts_with($header, "GIF89a")) {
                    throw InvalidMediaException::disguisedMalware('File claiming to be GIF lacks standard GIF header.');
                }
                break;

            case 'image/webp':
                // WebP: RIFF header (bytes 0-3) and WEBP (bytes 8-11)
                if (!str_starts_with($header, 'RIFF') || substr($header, 8, 4) !== 'WEBP') {
                    throw InvalidMediaException::disguisedMalware('File claiming to be WebP lacks RIFF/WEBP signature.');
                }
                break;

            case 'image/avif':
                // AVIF: ISO Base Media header with ftypavif or ftypavis
                $ftyp = substr($header, 4, 8);
                if (!str_contains($ftyp, 'ftyp') || (!str_contains($header, 'avif') && !str_contains($header, 'avis') && !str_contains($header, 'mif1'))) {
                    throw InvalidMediaException::disguisedMalware('File claiming to be AVIF lacks ftypavif container signature.');
                }
                break;

            case 'application/pdf':
                // PDF magic bytes: %PDF-
                if (!str_starts_with($header, '%PDF-')) {
                    throw InvalidMediaException::disguisedMalware('File claiming to be PDF lacks %PDF- magic signature.');
                }
                break;

            case 'application/vnd.openxmlformats-officedocument.wordprocessingml.document':
            case 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet':
                // Office XML / ZIP format starts with PK\x03\x04
                if (!str_starts_with($header, "PK\x03\x04")) {
                    throw InvalidMediaException::disguisedMalware('Office document lacks valid ZIP/PK binary container signature.');
                }
                break;

            case 'video/mp4':
            case 'video/quicktime':
                // MP4 / QuickTime: 4-byte size followed by ftyp
                if (substr($header, 4, 4) !== 'ftyp' && substr($header, 4, 4) !== 'moov') {
                    throw InvalidMediaException::disguisedMalware('Video file lacks valid MP4/QuickTime container atom.');
                }
                break;

            case 'video/webm':
                // WebM EBML header: \x1A\x45\xDF\xA3
                if (!str_starts_with($header, "\x1A\x45\xDF\xA3")) {
                    throw InvalidMediaException::disguisedMalware('Video file lacks valid WebM EBML header.');
                }
                break;
        }
    }

    /**
     * Validate that file extension strictly matches the verified MIME type.
     */
    private function validateExtensionMimeConsistency(string $extension, string $detectedMime): void
    {
        $allowedExtensions = self::MIME_TO_EXTENSIONS[$detectedMime] ?? [];

        if (empty($allowedExtensions)) {
            throw InvalidMediaException::invalidFileType($detectedMime);
        }

        if (!in_array($extension, $allowedExtensions, true)) {
            throw InvalidMediaException::mimeMismatch($extension, $detectedMime);
        }
    }

    /**
     * Scan file content for disguised web shells, polyglot payloads, and PHP/ASP code injections.
     */
    private function scanForMaliciousPayloads(string $path, string $mimeType): void
    {
        // Don't read huge video files into memory; scan first 1MB and last 64KB where payloads hide
        $fileSize = (int) filesize($path);
        $readLength = min($fileSize, 1024 * 1024); // Up to 1MB

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return;
        }

        $headChunk = fread($handle, $readLength) ?: '';
        
        $tailChunk = '';
        if ($fileSize > $readLength) {
            fseek($handle, -min($fileSize, 65536), SEEK_END);
            $tailChunk = fread($handle, 65536) ?: '';
        }
        fclose($handle);

        $contentToScan = $headChunk . "\n" . $tailChunk;

        // Signatures of PHP / ASP execution markers (strictly targeted to prevent false positives on binary entropy)
        $maliciousPatterns = [
            '/<\?php\b/i'                     => 'PHP opening tag',
            '/<\?=\s*[\$a-zA-Z_\'"]/i'        => 'PHP short echo tag',
            '/<script\s+language=["\']?php/i' => 'PHP script tag',
            '/<%(?:[\s\S]{0,500}?(?:eval|execute|response\b|server\b|request\b|wscript\b)\s*[\(\.\[][\s\S]{0,500}?%>)|\b<%@\s*Language\b/i' => 'ASP execution marker',
            '/__halt_compiler\s*\(/i'         => 'PHP compiler halt (Phar archive exploit)',
        ];

        foreach ($maliciousPatterns as $pattern => $description) {
            if (preg_match($pattern, $contentToScan)) {
                throw InvalidMediaException::maliciousPayloadDetected($description);
            }
        }

        // ImageTragick / GraphicsMagick / CVE-2016-3714 payload detection
        if (str_starts_with($mimeType, 'image/')) {
            $imageTragickPatterns = [
                '/push\s+graphic-context/i' => 'ImageTragick exploit vector (push graphic-context)',
                '/pop\s+graphic-context/i'  => 'ImageTragick exploit vector (pop graphic-context)',
                '/\b(ephemeral|msl|label|caption):/i' => 'ImageMagick dangerous protocol delegation',
                '/https?:\/\/.*\|\s*[\'"]?[\w\/.-]+/i' => 'ImageMagick shell command pipe',
            ];

            foreach ($imageTragickPatterns as $pattern => $description) {
                if (preg_match($pattern, $contentToScan)) {
                    throw InvalidMediaException::maliciousPayloadDetected($description);
                }
            }
        }
    }

    /**
     * Deep SVG sanitization and XML External Entity (XXE) / XSS prevention.
     */
    private function validateSvgSecurity(string $path): void
    {
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            throw InvalidMediaException::disguisedMalware('SVG file is empty or unreadable.');
        }

        // XXE prevention: reject XML DOCTYPE and ENTITY declarations
        if (preg_match('/<!DOCTYPE/i', $content) || preg_match('/<!ENTITY/i', $content)) {
            throw InvalidMediaException::invalidSvgStructure('XML DOCTYPE or ENTITY declaration detected (XXE risk).');
        }

        // Disallow dangerous elements
        $dangerousTags = [
            'script', 'foreignobject', 'embed', 'object', 'iframe', 'frame',
            'frameset', 'applet', 'meta', 'link', 'audio', 'video'
        ];

        foreach ($dangerousTags as $tag) {
            if (preg_match('/<\s*' . $tag . '\b/i', $content)) {
                throw InvalidMediaException::invalidSvgStructure("Disallowed SVG tag [{$tag}] detected.");
            }
        }

        // Disallow dangerous attributes (inline JS event handlers and URI schemes)
        if (preg_match('/[\s\'"]on[a-z]+\s*=/i', $content)) {
            throw InvalidMediaException::invalidSvgStructure('Inline JavaScript event handler detected in SVG.');
        }

        if (preg_match('/(?:href|xlink:href|src)\s*=\s*["\']\s*(?:javascript|data|vbscript):/i', $content)) {
            throw InvalidMediaException::invalidSvgStructure('Dangerous script URI detected in SVG.');
        }
    }

    /**
     * Validate raster image integrity and prevent Decompression Bomb (Pixel Flood) attacks.
     */
    private function validateRasterImageIntegrity(string $path): void
    {
        // Suppress warnings from getimagesize on malformed input; we handle errors gracefully
        $imageInfo = @getimagesize($path);
        if ($imageInfo === false) {
            throw InvalidMediaException::disguisedMalware('Image raster data could not be parsed or is corrupted.');
        }

        [$width, $height] = $imageInfo;

        if ($width <= 0 || $height <= 0) {
            throw InvalidMediaException::disguisedMalware('Invalid image dimensions (zero or negative).');
        }

        if ($width > self::MAX_IMAGE_WIDTH || $height > self::MAX_IMAGE_HEIGHT) {
            throw InvalidMediaException::dimensionsExceeded(
                $width,
                $height,
                self::MAX_IMAGE_WIDTH,
                self::MAX_IMAGE_HEIGHT
            );
        }

        $totalPixels = $width * $height;
        if ($totalPixels > self::MAX_TOTAL_PIXELS) {
            throw InvalidMediaException::disguisedMalware(
                "Image pixel count ({$totalPixels}) exceeds safe memory limit (Decompression Bomb protection)."
            );
        }
    }

    /**
     * Get allowed MIME types for a specific media type
     */
    public function getAllowedMimeTypes(string $mediaType): array
    {
        return self::ALLOWED_MIME_TYPES[$mediaType] ?? [];
    }

    /**
     * Get maximum file size for a specific media type
     */
    public function getMaxFileSize(string $mediaType): int
    {
        return self::MAX_FILE_SIZES[$mediaType] ?? 0;
    }

    /**
     * Check if MIME type is allowed
     */
    public function isMimeTypeAllowed(string $mimeType): bool
    {
        $mediaType = MediaType::fromMimeType($mimeType);
        $allowedMimeTypes = self::ALLOWED_MIME_TYPES[$mediaType->getValue()] ?? [];
        
        return in_array($mimeType, $allowedMimeTypes, true);
    }
}
