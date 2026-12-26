<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

final class MediaPreviewUrlWebpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionTableSeeder::class);
    }

    #[Test]
    public function webp_media_resolves_real_preview_webp_url_in_model_serialization_and_api_response(): void
    {
        Storage::fake('modules');
        config()->set('media.disk', 'modules');
        config()->set('media-library.disk_name', 'modules');

        $author = User::factory()->create();
        $author->assignRole('author');

        $mediaId = (string) Str::ulid();
        $media = new MediaModel([
            'uuid'                  => (string) Str::uuid(),
            'model_type'            => $author->getMorphClass(),
            'model_id'              => (string) $author->id,
            'collection_name'       => 'articles',
            'name'                  => 'Sample WebP',
            'file_name'             => $mediaId . '.webp',
            'mime_type'             => 'image/webp',
            'disk'                  => 'modules',
            'conversions_disk'      => 'modules',
            'size'                  => 512,
            'status'                => 'ready',
            'manipulations'         => [],
            'responsive_images'     => [],
            'custom_properties'     => ['uploaded_by' => (string) $author->id],
            'generated_conversions' => ['preview' => true, 'thumb' => true, 'webp' => true],
        ]);
        $media->id = $mediaId;
        $media->save();

        $pathGen = new ModulesPathGenerator();
        $dir = $pathGen->getPath($media);
        $convDir = $pathGen->getPathForConversions($media);

        Storage::disk('modules')->put($dir . $media->file_name, 'fake-webp-original');
        Storage::disk('modules')->put($convDir . $mediaId . '-preview.webp', 'fake-webp-preview');

        $fresh = MediaModel::findOrFail($mediaId);

        $this->assertStringEndsWith("conversions/{$mediaId}-preview.webp", $fresh->preview_url);
        $this->assertStringNotContainsString('-preview.jpg', $fresh->preview_url);

        $serialized = $fresh->toArray();
        $this->assertStringEndsWith("conversions/{$mediaId}-preview.webp", $serialized['preview_url']);

        $response = $this->actingAs($author, 'web')->getJson(route('api.media.index'));
        $response->assertStatus(200);
        $item = collect($response->json('data'))->firstWhere('id', $mediaId);
        $this->assertNotNull($item);
        $this->assertStringEndsWith("conversions/{$mediaId}-preview.webp", $item['preview_url']);
        $this->assertStringNotContainsString('-preview.jpg', $item['preview_url']);
    }

    #[Test]
    public function webp_media_falls_back_to_existing_original_url_when_preview_file_is_missing_on_disk(): void
    {
        Storage::fake('modules');
        config()->set('media.disk', 'modules');
        config()->set('media-library.disk_name', 'modules');

        $author = User::factory()->create();
        $author->assignRole('author');

        $mediaId = (string) Str::ulid();
        $media = new MediaModel([
            'uuid'                  => (string) Str::uuid(),
            'model_type'            => $author->getMorphClass(),
            'model_id'              => (string) $author->id,
            'collection_name'       => 'articles',
            'name'                  => 'WebP No Preview',
            'file_name'             => $mediaId . '.webp',
            'mime_type'             => 'image/webp',
            'disk'                  => 'modules',
            'conversions_disk'      => 'modules',
            'size'                  => 512,
            'status'                => 'ready',
            'manipulations'         => [],
            'responsive_images'     => [],
            'custom_properties'     => ['uploaded_by' => (string) $author->id],
            'generated_conversions' => ['preview' => true],
        ]);
        $media->id = $mediaId;
        $media->save();

        $pathGen = new ModulesPathGenerator();
        $dir = $pathGen->getPath($media);
        Storage::disk('modules')->put($dir . $media->file_name, 'fake-webp-original');

        $fresh = MediaModel::findOrFail($mediaId);
        $this->assertStringEndsWith("{$mediaId}.webp", $fresh->preview_url);
        $this->assertStringNotContainsString('-preview.jpg', $fresh->preview_url);
    }
}
