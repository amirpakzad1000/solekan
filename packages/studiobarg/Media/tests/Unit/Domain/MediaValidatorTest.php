<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Domain;

use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Media\Domain\Exceptions\InvalidMediaException;
use Studiobarg\Media\Domain\Services\MediaValidator;

class MediaValidatorTest extends TestCase
{
    private MediaValidator $validator;
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new MediaValidator();
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'media_val_tests_' . uniqid();
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    private function createRealJpeg(int $width = 10, int $height = 10): string
    {
        $path = $this->tempDir . '/valid.jpg';
        $img = imagecreatetruecolor($width, $height);
        imagejpeg($img, $path);
        imagedestroy($img);
        return $path;
    }

    private function createRealPng(int $width = 10, int $height = 10): string
    {
        $path = $this->tempDir . '/valid.png';
        $img = imagecreatetruecolor($width, $height);
        imagepng($img, $path);
        imagedestroy($img);
        return $path;
    }

    #[Test]
    public function it_validates_a_legitimate_jpeg_image(): void
    {
        $path = $this->createRealJpeg();
        $file = new UploadedFile($path, 'valid.jpg', 'image/jpeg', null, true);

        $this->validator->validate($file);
        $this->assertTrue(true); // No exception thrown
    }

    #[Test]
    public function it_validates_a_legitimate_jfif_image(): void
    {
        $path = $this->createRealJpeg();
        $file = new UploadedFile($path, 'photo.jfif', 'image/jpeg', null, true);

        $this->validator->validate($file);
        $this->assertTrue(true); // No exception thrown
    }

    #[Test]
    public function it_validates_a_legitimate_png_image(): void
    {
        $path = $this->createRealPng();
        $file = new UploadedFile($path, 'valid.png', 'image/png', null, true);

        $this->validator->validate($file);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_a_text_file_disguised_as_a_jpeg(): void
    {
        $path = $this->tempDir . '/fake.jpg';
        file_put_contents($path, 'Just some innocent text pretending to be a JPG file');
        $file = new UploadedFile($path, 'fake.jpg', 'image/jpeg', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->validator->validate($file);
    }

    #[Test]
    public function it_blocks_dangerous_double_extensions(): void
    {
        $path = $this->createRealJpeg();
        $file = new UploadedFile($path, 'shell.php.jpg', 'image/jpeg', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/dangerous or blocked file extension/i');
        $this->validator->validate($file);
    }

    #[Test]
    public function it_blocks_dangerous_phtml_extension(): void
    {
        $path = $this->createRealJpeg();
        $file = new UploadedFile($path, 'malware.phtml', 'image/jpeg', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->validator->validate($file);
    }

    #[Test]
    public function it_detects_embedded_php_opening_tags_in_image(): void
    {
        $path = $this->tempDir . '/polyglot.jpg';
        // Create valid JPEG header followed by PHP script payload
        $jpegData = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00" . "<?php phpinfo(); ?>";
        file_put_contents($path, $jpegData);
        $file = new UploadedFile($path, 'polyglot.jpg', 'image/jpeg', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->validator->validate($file);
    }

    #[Test]
    public function it_allows_jpeg_with_random_binary_entropy_matching_percent_symbol(): void
    {
        $path = $this->createRealJpeg();
        // Append raw bytes 0x3C 0x25 (<%) representing random entropy without ASP script keywords
        file_put_contents($path, "<%random_binary_compressed_noise_here", FILE_APPEND);
        $file = new UploadedFile($path, 'entropy.jpg', 'image/jpeg', null, true);

        // Should not throw InvalidMediaException for malicious payload
        $this->validator->validate($file);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_allows_jpeg_with_random_bytes_resembling_asp_or_php_markers(): void
    {
        $path = $this->createRealJpeg();
        // Append raw bytes representing <%= and <%@ which frequently occur in random binary image data
        file_put_contents($path, "<%@ \x89\xfa <%= \x12\x34", FILE_APPEND);
        $file = new UploadedFile($path, 'entropy_asp.jpg', 'image/jpeg', null, true);

        $this->validator->validate($file);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_detects_asp_script_execution_payload(): void
    {
        $path = $this->tempDir . '/asp_shell.jpg';
        $payload = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00" . '<% eval(Request("cmd")) %>';
        file_put_contents($path, $payload);
        $file = new UploadedFile($path, 'asp_shell.jpg', 'image/jpeg', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/ASP execution marker/i');
        $this->validator->validate($file);
    }

    #[Test]
    public function it_detects_imagetragick_exploit_vectors(): void
    {
        $path = $this->tempDir . '/exploit.jpg';
        $payload = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00" . "push graphic-context\nviewbox 0 0 640 480\nimage over 0,0 0,0 'https://example.com/evil.jpg'|ls -la'\npop graphic-context";
        file_put_contents($path, $payload);
        $file = new UploadedFile($path, 'exploit.jpg', 'image/jpeg', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/ImageTragick/i');
        $this->validator->validate($file);
    }

    #[Test]
    public function it_rejects_svg_by_default_when_allow_svg_is_disabled(): void
    {
        $path = $this->tempDir . '/clean-default.svg';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><circle cx="50" cy="50" r="40" fill="green"/></svg>';
        file_put_contents($path, $svg);
        $file = new UploadedFile($path, 'clean-default.svg', 'image/svg+xml', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/image\/svg\+xml/i');
        $this->validator->validate($file);
    }

    #[Test]
    public function it_rejects_svg_with_xxe_doctype_or_entity(): void
    {
        $validator = new MediaValidator(allowSvg: true);
        $path = $this->tempDir . '/xxe.svg';
        $svg = '<?xml version="1.0"?><!DOCTYPE test [ <!ENTITY xxe SYSTEM "file:///etc/passwd"> ]><svg>&xxe;</svg>';
        file_put_contents($path, $svg);
        $file = new UploadedFile($path, 'xxe.svg', 'image/svg+xml', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/XXE risk/i');
        $validator->validate($file);
    }

    #[Test]
    public function it_rejects_svg_with_script_tags(): void
    {
        $validator = new MediaValidator(allowSvg: true);
        $path = $this->tempDir . '/xss.svg';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert("XSS")</script></svg>';
        file_put_contents($path, $svg);
        $file = new UploadedFile($path, 'xss.svg', 'image/svg+xml', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/Disallowed SVG tag/i');
        $validator->validate($file);
    }

    #[Test]
    public function it_rejects_svg_with_inline_event_handlers(): void
    {
        $validator = new MediaValidator(allowSvg: true);
        $path = $this->tempDir . '/onload.svg';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><circle cx="50" cy="50" r="40"/></svg>';
        file_put_contents($path, $svg);
        $file = new UploadedFile($path, 'onload.svg', 'image/svg+xml', null, true);

        $this->expectException(InvalidMediaException::class);
        $this->expectExceptionMessageMatches('/Inline JavaScript event handler/i');
        $validator->validate($file);
    }

    #[Test]
    public function it_validates_clean_safe_svg_when_explicitly_enabled(): void
    {
        $validator = new MediaValidator(allowSvg: true);
        $path = $this->tempDir . '/clean.svg';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><circle cx="50" cy="50" r="40" fill="green"/></svg>';
        file_put_contents($path, $svg);
        $file = new UploadedFile($path, 'clean.svg', 'image/svg+xml', null, true);

        $validator->validate($file);
        $this->assertTrue(true);
    }
}

