<?php

declare(strict_types=1);

namespace Studiobarg\Media\Tests\Unit\Presentation;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Studiobarg\Media\Application\Commands\DeleteMediaCommand;
use Studiobarg\Media\Application\Commands\ReplaceMediaCommand;
use Studiobarg\Media\Application\Commands\UpdateMediaCommand;
use Studiobarg\Media\Application\Commands\UploadMediaCommand;
use Studiobarg\Media\Application\Handlers\DeleteMediaHandler;
use Studiobarg\Media\Application\Handlers\GetMediaHandler;
use Studiobarg\Media\Application\Handlers\ListMediaHandler;
use Studiobarg\Media\Application\Handlers\ReplaceMediaHandler;
use Studiobarg\Media\Application\Handlers\UpdateMediaHandler;
use Studiobarg\Media\Application\Handlers\UploadMediaHandler;
use Studiobarg\Media\Domain\Contracts\MediaRepositoryInterface;
use Studiobarg\Media\Domain\Contracts\MediaUrlResolverInterface;
use Studiobarg\Media\Domain\ValueObjects\MediaDTO;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Presentation\Http\Controllers\AdminMediaController;
use Studiobarg\Media\Presentation\Http\Requests\UpdateMediaRequest;
use Studiobarg\Media\Presentation\Http\Requests\UploadMediaRequest;
use Illuminate\Http\Request;

class AdminMediaControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected function setUp(): void
    {
        parent::setUp();
        Gate::before(fn () => true);
    }

    #[Test]
    public function it_deletes_media_via_api_and_returns_json_response(): void
    {
        $uploadHandler = Mockery::mock(UploadMediaHandler::class);
        $deleteHandler = Mockery::mock(DeleteMediaHandler::class);
        $getMediaHandler = Mockery::mock(GetMediaHandler::class);
        $listMediaHandler = Mockery::mock(ListMediaHandler::class);
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $replaceHandler = Mockery::mock(ReplaceMediaHandler::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new AdminMediaController(
            $uploadHandler,
            $deleteHandler,
            $getMediaHandler,
            $listMediaHandler,
            $repository,
            $replaceHandler,
            $urlResolver
        );

        $mediaModel = new MediaModel();
        $mediaModel->id = 88;
        $mediaModel->name = 'obsolete_banner';

        $deleteHandler->shouldReceive('handle')
            ->once()
            ->withArgs(function (DeleteMediaCommand $cmd) {
                return $cmd->mediaId === '88';
            });

        $user = Mockery::mock(\Illuminate\Contracts\Auth\Authenticatable::class, \Illuminate\Contracts\Auth\Access\Authorizable::class);
        $user->shouldReceive('getAuthIdentifier')->andReturn(1);
        $user->shouldReceive('can')->andReturn(true);
        $this->actingAs($user);

        // Request with Expects JSON header
        $request = Request::create('/admin/media/88', 'DELETE', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $this->app->instance('request', $request);

        $response = $controller->destroy($mediaModel);

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertEquals('Media deleted successfully', $content['message']);
    }

    #[Test]
    public function it_replaces_media_via_api_and_returns_json_response(): void
    {
        $uploadHandler = Mockery::mock(UploadMediaHandler::class);
        $deleteHandler = Mockery::mock(DeleteMediaHandler::class);
        $getMediaHandler = Mockery::mock(GetMediaHandler::class);
        $listMediaHandler = Mockery::mock(ListMediaHandler::class);
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $replaceHandler = Mockery::mock(ReplaceMediaHandler::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new AdminMediaController(
            $uploadHandler,
            $deleteHandler,
            $getMediaHandler,
            $listMediaHandler,
            $repository,
            $replaceHandler,
            $urlResolver
        );

        $tempFile = tempnam(sys_get_temp_dir(), 'replace_file');
        file_put_contents($tempFile, 'new updated banner content');
        $uploadedFile = new UploadedFile($tempFile, 'new_banner.png', 'image/png', null, true);

        $mediaModel = new MediaModel();
        $mediaModel->id = 55;
        $mediaModel->name = 'old_banner';
        $mediaModel->model_type = 'App\\Models\\Article';
        $mediaModel->model_id = '12';
        $mediaModel->collection_name = 'hero';

        $request = Request::create('/api/media/55/replace', 'POST', [
            'name' => 'updated_banner',
            'alt_text' => 'New Hero Banner',
        ], [], ['file' => $uploadedFile], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $user = Mockery::mock(\Illuminate\Contracts\Auth\Authenticatable::class, \Illuminate\Contracts\Auth\Access\Authorizable::class);
        $user->shouldReceive('getKey')->andReturn(1);
        $user->shouldReceive('getAuthIdentifier')->andReturn(1);
        $user->shouldReceive('can')->with('update', $mediaModel)->andReturn(true);
        $this->actingAs($user);
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);

        $newMediaDto = new MediaDTO(
            id: 'media-replaced-77',
            name: 'updated_banner',
            fileName: 'new_banner.png',
            mimeType: 'image/png',
            size: 2048,
            status: 'ready'
        );

        $replaceHandler->shouldReceive('handle')
            ->once()
            ->withArgs(function (ReplaceMediaCommand $cmd) {
                return $cmd->oldMediaId === '55'
                    && $cmd->context->modelType === 'App\\Models\\Article'
                    && $cmd->context->collection === 'hero';
            })
            ->andReturn($newMediaDto);

        $urlResolver->shouldReceive('resolve')
            ->once()
            ->with('media-replaced-77')
            ->andReturn('https://cdn.studiobarg.com/media/media-replaced-77/new_banner.png');

        $response = $controller->replace($request, $mediaModel);

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertEquals('Media replaced successfully', $content['message']);
        $this->assertEquals('media-replaced-77', $content['data']['id']);
        $this->assertEquals('https://cdn.studiobarg.com/media/media-replaced-77/new_banner.png', $content['url']);
    }

    #[Test]
    public function it_updates_media_with_multilingual_metadata_via_update_command(): void
    {
        $uploadHandler = Mockery::mock(UploadMediaHandler::class);
        $deleteHandler = Mockery::mock(DeleteMediaHandler::class);
        $getMediaHandler = Mockery::mock(GetMediaHandler::class);
        $listMediaHandler = Mockery::mock(ListMediaHandler::class);
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $replaceHandler = Mockery::mock(ReplaceMediaHandler::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);
        $updateHandler = Mockery::mock(UpdateMediaHandler::class);

        $controller = new AdminMediaController(
            $uploadHandler,
            $deleteHandler,
            $getMediaHandler,
            $listMediaHandler,
            $repository,
            $replaceHandler,
            $urlResolver,
            $updateHandler
        );

        $mediaModel = new MediaModel();
        $mediaModel->id = 70;
        $mediaModel->name = 'initial_name';

        $user = Mockery::mock(\Illuminate\Contracts\Auth\Authenticatable::class, \Illuminate\Contracts\Auth\Access\Authorizable::class);
        $user->shouldReceive('getAuthIdentifier')->andReturn(1);
        $user->shouldReceive('can')->andReturn(true);
        $this->actingAs($user);

        $request = UpdateMediaRequest::create('/admin/media/70', 'PATCH', [
            'name' => 'refined_name',
            'alt' => [
                'fa' => 'عنوان فارسی سئو',
                'en' => 'English SEO Title',
            ],
            'description' => [
                'fa' => 'توضیحات فارسی عکس',
                'en' => 'English photo caption',
            ],
        ], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);

        $updatedDto = new MediaDTO(
            id: '70',
            name: 'refined_name',
            fileName: 'pic.jpg',
            mimeType: 'image/jpeg',
            customProperties: [
                'alt' => ['fa' => 'عنوان فارسی سئو', 'en' => 'English SEO Title'],
                'description' => ['fa' => 'توضیحات فارسی عکس', 'en' => 'English photo caption'],
            ]
        );

        $updateHandler->shouldReceive('handle')
            ->once()
            ->withArgs(function (UpdateMediaCommand $cmd) {
                return $cmd->mediaId === '70'
                    && $cmd->name === 'refined_name'
                    && ($cmd->alt['fa'] ?? '') === 'عنوان فارسی سئو'
                    && ($cmd->alt['en'] ?? '') === 'English SEO Title'
                    && ($cmd->description['fa'] ?? '') === 'توضیحات فارسی عکس'
                    && ($cmd->description['en'] ?? '') === 'English photo caption';
            })
            ->andReturn($updatedDto);

        $response = $controller->update($request, $mediaModel);

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertEquals('70', $content['data']['id']);
        $this->assertEquals('refined_name', $content['data']['name']);
        $this->assertEquals('عنوان فارسی سئو', $content['data']['custom_properties']['alt']['fa']);
        $this->assertEquals('English SEO Title', $content['data']['custom_properties']['alt']['en']);
    }

    #[Test]
    public function it_stores_uploaded_media_from_standard_web_form_and_redirects_to_gallery(): void
    {
        $uploadHandler = Mockery::mock(UploadMediaHandler::class);
        $deleteHandler = Mockery::mock(DeleteMediaHandler::class);
        $getMediaHandler = Mockery::mock(GetMediaHandler::class);
        $listMediaHandler = Mockery::mock(ListMediaHandler::class);
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $replaceHandler = Mockery::mock(ReplaceMediaHandler::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);
        $updateHandler = Mockery::mock(UpdateMediaHandler::class);

        $controller = new AdminMediaController(
            $uploadHandler,
            $deleteHandler,
            $getMediaHandler,
            $listMediaHandler,
            $repository,
            $replaceHandler,
            $urlResolver,
            $updateHandler
        );

        $tempFile = tempnam(sys_get_temp_dir(), 'web_upload_test');
        file_put_contents($tempFile, 'web upload dummy content');
        $uploadedFile = new UploadedFile($tempFile, 'document.pdf', 'application/pdf', null, true);

        $request = UploadMediaRequest::create('/admin/media/upload', 'POST', [
            'collection' => 'documents',
            'name' => 'Monthly Report',
        ], [], ['file' => $uploadedFile]);

        $user = new class extends \Illuminate\Foundation\Auth\User {
            public function getAuthIdentifier() { return 1; }
            public function getKey() { return 1; }
        };
        $request->setUserResolver(fn () => $user);

        $mediaDto = new MediaDTO(
            id: 'media-web-123',
            name: 'Monthly Report',
            fileName: 'document.pdf',
            mimeType: 'application/pdf',
            status: 'ready'
        );

        $uploadHandler->shouldReceive('handle')
            ->once()
            ->andReturn($mediaDto);

        $response = $controller->store($request);

        // Standard web form submission redirects back to admin gallery with success flash
        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(route('admin.media.index'), $response->getTargetUrl());
        $this->assertTrue(session()->has('success'));
    }

    #[Test]
    public function it_updates_media_via_api_using_spatie_custom_property(): void
    {
        $uploadHandler = Mockery::mock(UploadMediaHandler::class);
        $deleteHandler = Mockery::mock(DeleteMediaHandler::class);
        $getMediaHandler = Mockery::mock(GetMediaHandler::class);
        $listMediaHandler = Mockery::mock(ListMediaHandler::class);
        $repository = Mockery::mock(MediaRepositoryInterface::class);
        $replaceHandler = Mockery::mock(ReplaceMediaHandler::class);
        $urlResolver = Mockery::mock(MediaUrlResolverInterface::class);

        $controller = new AdminMediaController(
            $uploadHandler,
            $deleteHandler,
            $getMediaHandler,
            $listMediaHandler,
            $repository,
            $replaceHandler,
            $urlResolver
        );

        $media = new MediaModel();
        $media->model_type = 'Studiobarg\\User\\Infrastructure\\Persistence\\Models\\UserModel';
        $media->model_id = '1';
        $media->collection_name = 'default';
        $media->name = 'initial_image';
        $media->file_name = 'image.jpg';
        $media->mime_type = 'image/jpeg';
        $media->disk = 'public';
        $media->size = 2048;
        $media->manipulations = [];
        $media->custom_properties = [];
        $media->generated_conversions = [];
        $media->responsive_images = [];
        $media->save();

        $mediaId = (string) $media->id;

        $user = Mockery::mock(\Illuminate\Contracts\Auth\Authenticatable::class, \Illuminate\Contracts\Auth\Access\Authorizable::class);
        $user->shouldReceive('getAuthIdentifier')->andReturn(1);
        $user->shouldReceive('can')->andReturn(true);
        $this->actingAs($user);

        $request = UpdateMediaRequest::create("/api/media/{$mediaId}", 'PUT', [
            'name' => 'updated_seo_image',
            'alt' => [
                'fa' => 'تصویر زیبا برای سئو',
                'en' => 'Beautiful image for SEO',
            ],
            'description' => [
                'fa' => 'توضیحات عکس در سایت',
                'en' => 'Image description on website',
            ],
        ], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);

        $response = $controller->apiUpdate($request, $mediaId);

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertEquals($mediaId, (string) $content['data']['id']);
        $this->assertEquals('updated_seo_image', $content['data']['name']);

        // Assert custom properties stored with Spatie native setCustomProperty
        $this->assertEquals('تصویر زیبا برای سئو', $content['data']['custom_properties']['alt']['fa']);
        $this->assertEquals('Beautiful image for SEO', $content['data']['custom_properties']['alt']['en']);
        $this->assertEquals('توضیحات عکس در سایت', $content['data']['custom_properties']['description']['fa']);
        $this->assertEquals('Image description on website', $content['data']['custom_properties']['description']['en']);

        // Assert fresh model from database also reflects persisted properties via Spatie getCustomProperty
        $fresh = MediaModel::find($mediaId);
        $this->assertEquals('تصویر زیبا برای سئو', $fresh->getCustomProperty('alt.fa'));
        $this->assertEquals('Beautiful image for SEO', $fresh->getCustomProperty('alt.en'));
        $this->assertEquals('توضیحات عکس در سایت', $fresh->getCustomProperty('description.fa'));
        $this->assertEquals('Image description on website', $fresh->getCustomProperty('description.en'));
    }
}
