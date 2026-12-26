<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Conversion;
use Studiobarg\Media\Application\DTOs\UploadChunkDTO;
use Studiobarg\Media\Application\Services\ChunkedMediaUploadService;
use Studiobarg\Media\Application\Services\MediaCollectionCleanupInterface;
use Studiobarg\Media\Domain\Exceptions\InvalidMediaException;
use Studiobarg\Media\Domain\Services\MediaValidator;
use Studiobarg\Media\Domain\ValueObjects\MediaContext;
use Studiobarg\Media\Infrastructure\Adapters\SpatieMediaAdapter;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Services\SpatieCollectionCleanupService;
use Studiobarg\Media\Infrastructure\Traits\HasStandardMediaConversions;
use Studiobarg\Media\Presentation\Http\Controllers\AdminMediaController;
use Studiobarg\Media\Presentation\Http\Controllers\UploadController;
use Studiobarg\Media\Presentation\Http\Requests\UploadMediaRequest;
use Studiobarg\RolePermission\Infrastructure\Database\Seeders\RolePermissionTableSeeder;
use Studiobarg\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

final class MediaHardeningAndPortabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionTableSeeder::class);
    }

    public function test_guest_and_non_admin_are_denied_admin_and_api_media_routes(): void
    {
        $this->assertContains($this->get('/admin/media')->getStatusCode(), [302, 401, 403]);
        $this->assertContains($this->getJson('/api/media')->getStatusCode(), [401, 403]);

        $regularUser = User::factory()->create();

        $this->actingAs($regularUser, 'web')
            ->get('/admin/media')
            ->assertStatus(403);

        $this->actingAs($regularUser, 'web')
            ->getJson('/api/media')
            ->assertStatus(403);

        $this->actingAs($regularUser, 'web')
            ->postJson('/api/media/upload', [])
            ->assertStatus(403);
    }

    public function test_author_and_content_admin_can_browse_and_upload_media_with_scoped_update_delete(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $authorRole = \Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel::firstOrCreate(
            ['name' => 'author', 'guard_name' => 'web'],
            ['id' => (string) \Illuminate\Support\Str::uuid()]
        );
        $contentAdminRole = \Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel::firstOrCreate(
            ['name' => 'content admin', 'guard_name' => 'web'],
            ['id' => (string) \Illuminate\Support\Str::uuid()]
        );

        $author = User::factory()->create();
        $author->assignRole($authorRole);

        $otherAuthor = User::factory()->create();
        $otherAuthor->assignRole($authorRole);

        $contentAdmin = User::factory()->create();
        $contentAdmin->assignRole($contentAdminRole);

        // Author can browse /api/media and upload an image
        $this->actingAs($author, 'web')
            ->getJson('/api/media')
            ->assertOk()
            ->assertJson(['success' => true]);

        $uploadResponse = $this->actingAs($author, 'web')
            ->postJson('/api/media/upload', [
                'file'       => UploadedFile::fake()->image('author-image.jpg', 200, 200),
                'collection' => 'articles',
            ]);
        $this->assertContains($uploadResponse->getStatusCode(), [200, 201, 202], $uploadResponse->getContent());

        // Content admin can browse /api/media and upload an image
        $this->actingAs($contentAdmin, 'web')
            ->getJson('/api/media')
            ->assertOk()
            ->assertJson(['success' => true]);

        // Media uploaded by another user: author cannot update/delete, content admin can
        $othersMedia = new MediaModel();
        $othersMedia->model_type = $otherAuthor->getMorphClass();
        $othersMedia->model_id = (string) $otherAuthor->getKey();
        $othersMedia->collection_name = 'articles';
        $othersMedia->name = 'others-image';
        $othersMedia->file_name = 'others-image.jpg';
        $othersMedia->mime_type = 'image/jpeg';
        $othersMedia->disk = 'public';
        $othersMedia->size = 1024;
        $othersMedia->manipulations = [];
        $othersMedia->custom_properties = ['uploaded_by' => (string) $otherAuthor->getKey()];
        $othersMedia->generated_conversions = [];
        $othersMedia->responsive_images = [];
        $othersMedia->save();

        $this->assertTrue($author->can('viewAny', MediaModel::class));
        $this->assertTrue($author->can('view', $othersMedia));
        $this->assertTrue($author->can('create', MediaModel::class));
        $this->assertFalse($author->can('update', $othersMedia));
        $this->assertFalse($author->can('delete', $othersMedia));

        $this->actingAs($author, 'web')
            ->putJson("/api/media/{$othersMedia->id}", ['name' => 'tampered'])
            ->assertStatus(403);

        $this->actingAs($author, 'web')
            ->deleteJson("/api/media/{$othersMedia->id}")
            ->assertStatus(403);

        $this->assertTrue($contentAdmin->can('update', $othersMedia));
        $this->assertTrue($contentAdmin->can('delete', $othersMedia));

        // Author CAN update and delete media they uploaded (uploaded_by)
        $authorsOwnMedia = new MediaModel();
        $authorsOwnMedia->model_type = $contentAdmin->getMorphClass();
        $authorsOwnMedia->model_id = (string) $contentAdmin->getKey();
        $authorsOwnMedia->collection_name = 'articles';
        $authorsOwnMedia->name = 'authors-own';
        $authorsOwnMedia->file_name = 'authors-own.jpg';
        $authorsOwnMedia->mime_type = 'image/jpeg';
        $authorsOwnMedia->disk = 'public';
        $authorsOwnMedia->size = 1024;
        $authorsOwnMedia->manipulations = [];
        $authorsOwnMedia->custom_properties = ['uploaded_by' => (string) $author->getKey()];
        $authorsOwnMedia->generated_conversions = [];
        $authorsOwnMedia->responsive_images = [];
        $authorsOwnMedia->save();

        $this->assertTrue($author->can('update', $authorsOwnMedia));
        $this->assertTrue($author->can('delete', $authorsOwnMedia));

        $this->actingAs($author, 'web')
            ->putJson("/api/media/{$authorsOwnMedia->id}", ['name' => 'author-updated-own'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($author, 'web')
            ->deleteJson("/api/media/{$authorsOwnMedia->id}")
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_non_owner_cannot_update_delete_or_access_another_users_chunk_session(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $media = new MediaModel();
        $media->model_type = $owner->getMorphClass();
        $media->model_id = (string) $owner->getKey();
        $media->collection_name = 'default';
        $media->name = 'owner-file';
        $media->file_name = 'owner-file.jpg';
        $media->mime_type = 'image/jpeg';
        $media->disk = 'public';
        $media->size = 1024;
        $media->manipulations = [];
        $media->custom_properties = ['uploaded_by' => (string) $owner->getKey()];
        $media->generated_conversions = [];
        $media->responsive_images = [];
        $media->save();

        $this->assertTrue($owner->can('update', $media));
        $this->assertTrue($owner->can('delete', $media));
        $this->assertFalse($otherUser->can('update', $media));
        $this->assertFalse($otherUser->can('delete', $media));

        Storage::fake('local');
        config(['media.temp_disk' => 'local']);

        /** @var ChunkedMediaUploadService $chunkService */
        $chunkService = app(ChunkedMediaUploadService::class);
        $tempChunk = tempnam(sys_get_temp_dir(), 'chunk_idor');
        file_put_contents($tempChunk, 'part-0');

        $chunkService->handleChunk(new UploadChunkDTO(
            uploadId: 'idor-session-1',
            chunkIndex: 0,
            totalChunks: 2,
            chunkFile: new UploadedFile($tempChunk, 'part0.bin', 'application/octet-stream', null, true),
            fileName: 'photo.jpg',
            totalSize: 100,
            context: new MediaContext(
                modelType: $owner->getMorphClass(),
                modelId: (string) $owner->getKey(),
                collection: 'default',
                uploadedBy: (int) $owner->getKey(),
            ),
        ));

        $this->expectException(AuthorizationException::class);
        $chunkService->assertOwnership('idor-session-1', $otherUser->getKey(), false);
    }

    public function test_dangerous_extensions_and_default_svg_are_blocked(): void
    {
        config(['media.allow_svg' => false]);
        $validator = new MediaValidator();

        $requestRules = (new UploadMediaRequest())->rules()['file'];
        $mimesRule = collect($requestRules)->first(fn ($rule) => is_string($rule) && str_starts_with($rule, 'mimes:'));
        $mimeTypesRule = collect($requestRules)->first(fn ($rule) => is_string($rule) && str_starts_with($rule, 'mimetypes:'));

        $this->assertNotNull($mimesRule);
        $this->assertNotNull($mimeTypesRule);
        $this->assertStringNotContainsString('svg', (string) $mimesRule);
        $this->assertStringNotContainsString('image/svg+xml', (string) $mimeTypesRule);

        foreach (['shell.php' => '<?php system("id"); ?>', 'xss.html' => '<script>alert(1)</script>', 'icon.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><circle r="5"/></svg>'] as $name => $contents) {
            $tmp = tempnam(sys_get_temp_dir(), 'bad_upload');
            file_put_contents($tmp, $contents);
            $uploaded = new UploadedFile($tmp, $name, null, null, true);

            try {
                $validator->validate($uploaded);
                $this->fail("Expected InvalidMediaException for {$name}");
            } catch (InvalidMediaException) {
                $this->addToAssertionCount(1);
            } finally {
                @unlink($tmp);
            }
        }
    }

    public function test_spatie_adapter_stores_ulid_filename_on_disk_instead_of_client_filename(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $tmp = tempnam(sys_get_temp_dir(), 'ulid_name');
        file_put_contents($tmp, "\xFF\xD8\xFF\xE0\x00\x10JFIF");
        $file = new UploadedFile($tmp, '../../malicious<script>.jpg', 'image/jpeg', null, true);

        /** @var SpatieMediaAdapter $adapter */
        $adapter = app(SpatieMediaAdapter::class);
        $dto = $adapter->storeInitial(
            file: $file,
            tempPath: 'media_temp/test.jpg',
            context: new MediaContext(
                modelType: 'user',
                modelId: '1',
                collection: 'default',
                uploadedBy: 1,
            ),
            contentHash: hash('sha256', 'dummy'),
        );

        @unlink($tmp);

        $this->assertSame($dto->id . '.jpg', $dto->fileName);
        $this->assertStringNotContainsString('malicious', $dto->fileName);
        $this->assertStringNotContainsString('..', $dto->fileName);
        $this->assertSame('malicious<script>.jpg', $dto->customProperties['original_name'] ?? null);
    }

    public function test_package_contracts_controllers_and_config_driven_conversions(): void
    {
        $this->assertTrue(is_subclass_of(AdminMediaController::class, Controller::class));
        $this->assertTrue(is_subclass_of(UploadController::class, Controller::class));
        $this->assertInstanceOf(SpatieCollectionCleanupService::class, app(MediaCollectionCleanupInterface::class));

        $limiter = RateLimiter::limiter('media-upload');
        $this->assertNotNull($limiter);
        $this->assertInstanceOf(Limit::class, $limiter(request()));

        config([
            'media.conversions.default_format' => 'webp',
            'media.conversions.enable_avif' => true,
            'media.conversions.variants.thumb.width' => 222,
            'media.conversions.variants.thumb.height' => 111,
        ]);

        $subject = new class {
            use HasStandardMediaConversions;

            /** @var array<string, Conversion> */
            public array $registered = [];

            public function addMediaConversion(string $name): Conversion
            {
                return $this->registered[$name] = Conversion::create($name);
            }

            public function registerConfigured(): array
            {
                $this->registerStandardConversions(['gallery'], false);

                return $this->registered;
            }
        };

        $conversions = $subject->registerConfigured();
        $this->assertArrayHasKey('thumb', $conversions);
        $this->assertArrayHasKey('avif', $conversions);
    }

    public function test_duplicate_upload_reuses_existing_media_without_overwriting_metadata_or_ownership(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $authorRole = \Studiobarg\RolePermission\Infrastructure\Persistence\Models\RoleModel::firstOrCreate(
            ['name' => 'author', 'guard_name' => 'web'],
            ['id' => (string) \Illuminate\Support\Str::uuid()]
        );

        $owner = User::factory()->create();
        $owner->assignRole($authorRole);

        $secondUploader = User::factory()->create();
        $secondUploader->assignRole($authorRole);

        $imageFile1 = UploadedFile::fake()->image('original-name.jpg', 120, 120);
        $binaryContent = file_get_contents($imageFile1->getRealPath());
        $sha256 = hash('sha256', (string) $binaryContent);

        $existing = new MediaModel();
        $existing->model_type = $owner->getMorphClass();
        $existing->model_id = (string) $owner->getKey();
        $existing->collection_name = 'services';
        $existing->name = 'Original Protected Title';
        $existing->file_name = 'protected-original.jpg';
        $existing->mime_type = 'image/jpeg';
        $existing->disk = 'public';
        $existing->size = strlen((string) $binaryContent);
        $existing->status = 'ready';
        $existing->content_hash = $sha256;
        $existing->manipulations = [];
        $existing->custom_properties = [
            'alt' => ['fa' => 'توضیح اصلی تصویر', 'en' => 'Original Alt'],
            'alt_text' => ['fa' => 'توضیح اصلی تصویر', 'en' => 'Original Alt'],
            'uploaded_by' => (string) $owner->getKey(),
        ];
        $existing->generated_conversions = [];
        $existing->responsive_images = [];
        $existing->save();

        // Create a second file upload with identical binary content but different metadata & ownership
        $tmpDup = tempnam(sys_get_temp_dir(), 'dup_media');
        file_put_contents($tmpDup, $binaryContent);
        $duplicateFile = new UploadedFile($tmpDup, 'overwriting-attempt.jpg', 'image/jpeg', null, true);

        $uploadResp = $this->actingAs($secondUploader, 'web')
            ->postJson('/api/media/upload', [
                'file' => $duplicateFile,
                'name' => 'Attempted Overwrite Title',
                'alt_text' => 'Attempted Overwrite Alt',
                'collection' => 'articles',
                'model_type' => $secondUploader->getMorphClass(),
                'model_id' => (string) $secondUploader->getKey(),
            ]);

        @unlink($tmpDup);

        $this->assertContains($uploadResp->getStatusCode(), [200, 201], $uploadResp->getContent());
        $uploadResp->assertJson([
            'success' => true,
            'duplicate_reused' => true,
            'message' => 'این تصویر قبلاً در کتابخانه رسانه موجود بود و انتخاب شد',
            'data' => [
                'id' => (string) $existing->id,
                'duplicate_reused' => true,
            ],
        ]);

        // Also verify AdminMediaController::store (/api/media) reuses without overwriting
        $tmpDup2 = tempnam(sys_get_temp_dir(), 'dup_media_admin');
        file_put_contents($tmpDup2, $binaryContent);
        $duplicateFile2 = new UploadedFile($tmpDup2, 'second-attempt.jpg', 'image/jpeg', null, true);

        $adminStoreResp = $this->actingAs($secondUploader, 'web')
            ->postJson('/api/media', [
                'file' => $duplicateFile2,
                'name' => 'Second Overwrite Attempt',
                'alt_text' => 'Second Overwrite Alt',
                'collection' => 'gallery',
            ]);

        @unlink($tmpDup2);

        $this->assertContains($adminStoreResp->getStatusCode(), [200, 201], $adminStoreResp->getContent());
        $adminStoreResp->assertJson([
            'success' => true,
            'duplicate_reused' => true,
            'message' => 'این تصویر قبلاً در کتابخانه رسانه موجود بود و انتخاب شد',
            'data' => [
                'id' => (string) $existing->id,
                'duplicate_reused' => true,
            ],
        ]);

        $this->assertSame(1, MediaModel::query()->where('content_hash', $sha256)->count());

        $fresh = $existing->fresh();
        $this->assertSame('Original Protected Title', $fresh->name);
        $this->assertSame('protected-original.jpg', $fresh->file_name);
        $this->assertSame('public', $fresh->disk);
        $this->assertSame('services', $fresh->collection_name);
        $this->assertSame($owner->getMorphClass(), $fresh->model_type);
        $this->assertSame((string) $owner->getKey(), (string) $fresh->model_id);
        $this->assertSame(['fa' => 'توضیح اصلی تصویر', 'en' => 'Original Alt'], $fresh->custom_properties['alt'] ?? null);
    }
}
