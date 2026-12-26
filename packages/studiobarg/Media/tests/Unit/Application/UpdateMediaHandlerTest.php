<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Application;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Studiobarg\Media\Application\Commands\UpdateMediaCommand;
use Studiobarg\Media\Application\Handlers\UpdateMediaHandler;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Exceptions\MediaNotFoundException;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;

class UpdateMediaHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    #[Test]
    public function it_updates_multilingual_metadata_and_returns_dto(): void
    {
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $handler = new UpdateMediaHandler($repository);

        $command = new UpdateMediaCommand(
            mediaId: 'media-101',
            alt: [
                'fa' => 'لوگوی شرکت',
                'en' => 'Company Logo',
            ],
            description: [
                'fa' => 'لوگوی رسمی جهت استفاده در هدر',
                'en' => 'Official logo for header usage',
            ],
            name: 'company_logo'
        );

        $expectedDto = new MediaDTO(
            id: 'media-101',
            name: 'company_logo',
            fileName: 'logo.png',
            mimeType: 'image/png',
            customProperties: [
                'alt' => ['fa' => 'لوگوی شرکت', 'en' => 'Company Logo'],
                'description' => ['fa' => 'لوگوی رسمی جهت استفاده در هدر', 'en' => 'Official logo for header usage'],
            ]
        );

        $repository->shouldReceive('updateMetadata')
            ->once()
            ->with(
                'media-101',
                ['fa' => 'لوگوی شرکت', 'en' => 'Company Logo'],
                ['fa' => 'لوگوی رسمی جهت استفاده در هدر', 'en' => 'Official logo for header usage'],
                'company_logo'
            )
            ->andReturn($expectedDto);

        $result = $handler->handle($command);

        $this->assertEquals('media-101', $result->id);
        $this->assertEquals('company_logo', $result->name);
        $this->assertEquals('لوگوی شرکت', $result->getAlt('fa'));
        $this->assertEquals('Company Logo', $result->getAlt('en'));
        $this->assertEquals('لوگوی رسمی جهت استفاده در هدر', $result->getCaption('fa'));
        $this->assertEquals('Official logo for header usage', $result->getCaption('en'));
    }

    #[Test]
    public function it_throws_media_not_found_exception_when_media_missing(): void
    {
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $handler = new UpdateMediaHandler($repository);

        $command = new UpdateMediaCommand(
            mediaId: 'non-existent',
            alt: ['fa' => 'تست'],
            description: ['fa' => 'توضیحات']
        );

        $repository->shouldReceive('updateMetadata')
            ->once()
            ->andReturn(null);

        $this->expectException(MediaNotFoundException::class);
        $handler->handle($command);
    }
}

