<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

class MediaDTOTest extends TestCase
{
    #[Test]
    public function it_resolves_multilingual_seo_metadata_correctly(): void
    {
        $dto = new MediaDTO(
            id: '01ABCDEF',
            name: 'luxury-villa',
            fileName: 'luxury-villa.jpg',
            mimeType: 'image/jpeg',
            disk: 'public',
            collection: 'properties',
            size: 1024,
            modelType: 'Property',
            modelId: '10',
            status: 'ready',
            contentHash: 'abc123hash',
            cdnUrl: null,
            customProperties: [
                'seo' => [
                    'alt_text' => [
                        'fa' => 'ویلای مدرن لوکس',
                        'en' => 'Luxury Modern Villa',
                    ],
                    'title' => [
                        'fa' => 'عنوان ملک ویلا',
                        'en' => 'Property Villa Title',
                    ],
                    'caption' => [
                        'fa' => 'توضیحات ویلا',
                        'en' => 'Villa Caption',
                    ],
                ],
                'next_gen' => ['webp', 'avif'],
            ],
            generatedConversions: ['thumb' => true, 'webp' => true, 'avif' => true],
            orderColumn: 1,
            createdAt: new \DateTimeImmutable(),
            updatedAt: new \DateTimeImmutable(),
        );

        // Explicit locale requests
        $this->assertEquals('ویلای مدرن لوکس', $dto->getAlt('fa'));
        $this->assertEquals('Luxury Modern Villa', $dto->getAlt('en'));

        $this->assertEquals('عنوان ملک ویلا', $dto->getTitle('fa'));
        $this->assertEquals('Property Villa Title', $dto->getTitle('en'));

        $this->assertEquals('توضیحات ویلا', $dto->getCaption('fa'));
        $this->assertEquals('Villa Caption', $dto->getCaption('en'));

        // Next-Gen flags
        $this->assertTrue($dto->hasWebp());
        $this->assertTrue($dto->hasAvif());

        // Structured SEO array
        $seo = $dto->getSeoMetadata();
        $this->assertArrayHasKey('alt_text', $seo);
        $this->assertArrayHasKey('title', $seo);
        $this->assertArrayHasKey('caption', $seo);
    }

    #[Test]
    public function it_handles_flat_string_seo_metadata_for_single_language(): void
    {
        $dto = new MediaDTO(
            id: '01ABCDEF',
            name: 'simple-image',
            fileName: 'simple.jpg',
            mimeType: 'image/jpeg',
            disk: 'public',
            collection: 'default',
            size: 512,
            modelType: null,
            modelId: null,
            status: 'ready',
            contentHash: null,
            cdnUrl: null,
            customProperties: [
                'alt_text' => 'A simple flat alt text',
                'caption'  => 'A simple description',
            ],
            generatedConversions: [],
            orderColumn: 0,
            createdAt: null,
            updatedAt: null,
        );

        $this->assertEquals('A simple flat alt text', $dto->getAlt());
        $this->assertEquals('simple-image', $dto->getTitle()); // Falls back to name
        $this->assertEquals('A simple description', $dto->getCaption());
    }
}

