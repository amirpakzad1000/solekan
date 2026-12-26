<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Media\Infrastructure\Services\ImageOptimizerService;

class ImageOptimizerServiceTest extends TestCase
{
    private ImageOptimizerService $service;
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ImageOptimizerService();
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'optimizer_tests_' . uniqid();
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

    private function createSampleImage(string $filename = 'sample.jpg', int $width = 60, int $height = 60): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . $filename;
        $img = imagecreatetruecolor($width, $height);
        $blue = imagecolorallocate($img, 0, 102, 204);
        imagefill($img, 0, 0, $blue);
        imagejpeg($img, $path);
        imagedestroy($img);
        return $path;
    }

    #[Test]
    public function it_strips_exif_metadata_and_retains_valid_image(): void
    {
        $path = $this->createSampleImage('exif_test.jpg');
        $this->assertFileExists($path);

        $result = $this->service->stripExif($path);
        $this->assertTrue($result);
        $this->assertFileExists($path);

        // Ensure resulting image is valid
        $info = @getimagesize($path);
        $this->assertIsArray($info);
        $this->assertEquals(60, $info[0]);
        $this->assertEquals(60, $info[1]);
    }

    #[Test]
    public function it_generates_next_gen_webp_and_avif_formats(): void
    {
        $path = $this->createSampleImage('hero.jpg');

        $formats = $this->service->generateNextGenFormats($path);

        $this->assertArrayHasKey('webp', $formats);
        $this->assertFileExists($formats['webp']);
        $this->assertStringEndsWith('.webp', $formats['webp']);

        if ($this->service->supportsAvif()) {
            $this->assertArrayHasKey('avif', $formats);
            $this->assertFileExists($formats['avif']);
            $this->assertStringEndsWith('.avif', $formats['avif']);
        }
    }

    #[Test]
    public function it_generates_thumbnails_and_previews(): void
    {
        $path = $this->createSampleImage('gallery_item.jpg', 800, 800);

        $thumb = $this->service->generateThumbnail($path, 150, 150);
        $this->assertNotNull($thumb);
        $this->assertFileExists($thumb);

        $preview = $this->service->generatePreview($path, 400, 400);
        $this->assertNotNull($preview);
        $this->assertFileExists($preview);
    }

    #[Test]
    public function it_converts_raster_image_to_optimized_webp(): void
    {
        $path = $this->createSampleImage('source.jpg', 200, 200);
        $webpTarget = $this->tempDir . DIRECTORY_SEPARATOR . 'converted.webp';

        $result = $this->service->convertToWebp($path, $webpTarget, 80);

        $this->assertNotNull($result);
        $this->assertFileExists($webpTarget);
        $this->assertEquals($webpTarget, $result);

        $info = @getimagesize($webpTarget);
        $this->assertIsArray($info);
        $this->assertEquals('image/webp', $info['mime']);
    }

    #[Test]
    public function it_generates_standard_webp_variants(): void
    {
        $path = $this->createSampleImage('multi_variant.jpg', 1600, 1200);

        $variants = $this->service->generateStandardWebpVariants($path);

        $this->assertIsArray($variants);
        foreach ($variants as $variantName => $variantPath) {
            $this->assertFileExists($variantPath);
            $this->assertStringEndsWith('.webp', $variantPath);
            $info = @getimagesize($variantPath);
            $this->assertEquals('image/webp', $info['mime']);
        }
    }
}

