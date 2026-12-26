# Media Module for StudioBarg Laravel Application

A comprehensive Media Management System built as a modular Laravel package, integrating with Spatie Media Library for robust file handling capabilities.

## Features

- **File Upload & Management**: Support for images, videos, audio, and documents
- **Media Collections**: Organize media into different collections (gallery, featured_image, documents, etc.)
- **Image Conversions**: Automatic generation of thumbnails and preview images
- **Polymorphic Relations**: Attach media to any model (Portfolio, Service, Article, User, etc.)
- **Reusable Components**: Blade components for upload, display, and gallery functionality
- **Security**: File type validation, size limits, and secure upload handling
- **Responsive Design**: Modern UI with Tailwind CSS and Alpine.js

## Installation

The Media module is already integrated into the StudioBarg application. It uses the existing `spatie/laravel-medialibrary` package.

## Configuration

### Media Library Configuration

The module uses the existing Media Library configuration at `config/media-library.php`. Key settings:

```php
'disk_name' => env('MEDIA_DISK', 'public'),
'max_file_size' => 1024 * 1024 * 10, // 10MB
'queue_conversions_by_default' => env('QUEUE_CONVERSIONS_BY_DEFAULT', true),
```

### File Type Restrictions

Supported file types and size limits:

- **Images**: JPG, PNG, GIF, WebP, SVG (max 5MB)
- **Videos**: MP4, AVI, MOV, WMV, FLV, WebM (max 100MB)
- **Audio**: MP3, WAV, OGG, AAC (max 20MB)
- **Documents**: PDF, DOC, DOCX, XLS, XLSX, TXT (max 10MB)

## Usage

### Basic Media Upload

```php
use Services\MediaService;

$mediaService = app(MediaService::class);
$media = $mediaService->uploadMedia(
    $request->file('file'),
    'gallery',
    ['name' => 'My Image', 'alt_text' => 'Description']
);
```

### Using Blade Components

#### Media Upload Component

```blade
<x-media-upload 
    collection="gallery" 
    :multiple="true" 
    accept="image/*,video/*"
    max-size="5MB" />
```

#### Media Display Component

```blade
<x-media-display 
    :media="$media" 
    conversion="thumb"
    :show-caption="true" />
```

#### Media Gallery Component

```blade
<x-media-gallery 
    :media-collection="$mediaFiles" 
    :columns="3" 
    :editable="true" 
    :sortable="true" />
```

### Model Integration

#### Implementing HasMedia Interface

```php
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Portfolio extends Model implements HasMedia
{
    use InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image')->useDisk('public');
        $this->addMediaCollection('gallery')->useDisk('public');
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->sharpen(10)
            ->nonQueued();
    }
}
```

#### Using Media in Models

```php
// Get featured image
$featuredImage = $portfolio->getFirstMedia('featured_image');
$imageUrl = $featuredImage ? $featuredImage->getUrl() : null;

// Get gallery images
$galleryImages = $portfolio->getMedia('gallery');

// Get thumbnail
$thumbnailUrl = $featuredImage ? $featuredImage->getUrl('thumb') : null;
```

## API Endpoints

### Media Management

- `GET /api/media` - List all media files
- `POST /api/media` - Upload new media
- `GET /api/media/{id}` - Get specific media
- `PUT /api/media/{id}` - Update media
- `DELETE /api/media/{id}` - Delete media
- `GET /api/media/collection/{collection}` - Get media by collection
- `POST /api/media/reorder` - Reorder media files
- `POST /api/media/bulk-delete` - Bulk delete media

### Query Parameters

- `collection` - Filter by collection name
- `type` - Filter by media type (image, video, audio, document)
- `search` - Search by media name
- `per_page` - Number of items per page (default: 20)

## Routes

### Web Routes

- `GET /admin/media` - Media management interface
- `GET /admin/media/upload` - Upload interface

### API Routes

All API routes are prefixed with `/api/media` and require authentication.

## Components

### MediaUpload Component

A drag-and-drop file upload component with progress tracking and validation.

**Props:**
- `collection` - Media collection name (default: 'default')
- `multiple` - Allow multiple file selection (default: false)
- `accept` - Accepted file types
- `maxSize` - Maximum file size
- `buttonText` - Custom button text
- `dropzoneText` - Custom dropzone text

### MediaDisplay Component

Displays individual media files with appropriate rendering for different types.

**Props:**
- `media` - Media model instance
- `conversion` - Image conversion to use (thumb, preview, etc.)
- `class` - Additional CSS classes
- `alt` - Alt text for images
- `caption` - Caption text
- `showCaption` - Show/hide caption (default: true)
- `lazy` - Enable lazy loading (default: true)
- `responsive` - Enable responsive behavior (default: true)

### MediaGallery Component

Displays a grid of media files with editing and sorting capabilities.

**Props:**
- `mediaCollection` - Collection of media files
- `columns` - Number of columns in grid (default: 3)
- `gap` - Gap between items (default: 4)
- `showThumbnails` - Show thumbnails (default: true)
- `thumbnailSize` - Thumbnail conversion size (default: 'thumb')
- `lazy` - Enable lazy loading (default: true)
- `editable` - Enable editing (default: false)
- `sortable` - Enable sorting (default: false)

## Service Classes

### MediaService

Main service class for media operations:

- `uploadMedia()` - Upload and process media files
- `updateMedia()` - Update media attributes
- `deleteMedia()` - Delete media files
- `bulkDeleteMedia()` - Delete multiple media files
- `reorderMedia()` - Reorder media files
- `getMediaStats()` - Get media statistics

## Security Features

- **File Type Validation**: Strict MIME type checking
- **Size Limits**: Configurable file size restrictions
- **Authentication**: All routes require authentication
- **CSRF Protection**: Built-in CSRF token validation
- **Secure Storage**: Files stored on configured disk with proper permissions

## File Storage

Media files are stored in the `storage/app/public/media/{collection}/{year}/{month}/` directory structure. The public disk should be configured and linked to `public/storage`.

## Image Conversions

The module automatically generates image conversions:

- **thumb**: 150x150px (Portfolio), 80x80px (User)
- **preview**: 600x600px
- **large**: 1200x1200px (Portfolio)

## Error Handling

The module includes comprehensive error handling:

- File validation errors
- Upload failures
- Storage errors
- Database errors

All errors are logged and returned as appropriate HTTP responses.

## Performance Optimization

- **Lazy Loading**: Images load only when needed
- **Image Conversions**: Pre-generated thumbnails and previews
- **Database Indexing**: Proper indexing on media table
- **Queue Support**: Background processing for image conversions

## Troubleshooting

### Common Issues

1. **File Upload Fails**
   - Check file size limits
   - Verify file type is allowed
   - Ensure storage disk is properly configured

2. **Images Not Displaying**
   - Check if storage link is created (`php artisan storage:link`)
   - Verify file permissions on storage directory
   - Check if image conversions are generated

3. **Media Not Attaching to Models**
   - Ensure model implements `HasMedia` interface
   - Check if `InteractsWithMedia` trait is used
   - Verify media collections are registered

### Debug Mode

Enable debug mode in `.env` to see detailed error messages:

```env
APP_DEBUG=true
```

## Contributing

When contributing to the Media module:

1. Follow PSR-12 coding standards
2. Add tests for new functionality
3. Update documentation
4. Ensure backward compatibility

## License

This module is part of the StudioBarg application and follows the same license terms.

## Support

For support and questions about the Media module, please contact the StudioBarg development team.

## Portable installation (Laravel 12)

Media can be installed without the StudioBarg application or any other StudioBarg
package. It requires PHP 8.2+, fileinfo, Laravel 12, and Spatie Media Library 11.
Use a PHP environment with GD/WebP or Imagick for raster conversions.

For a **fresh** Laravel application, register the private package repository (or a
local path repository), then install:

```bash
composer require studiobarg/media:@dev
php artisan vendor:publish --tag=media-config
php artisan migrate
php artisan storage:link
```

Media owns the `media` table with string/ULID keys and processing columns. Do
**not** publish Spatie's separate default media migration in the same project.
Team and other HasMedia models may share this table. Installing Media in an
existing application which already has Spatie's native integer-ID table requires
an explicit, backed-up schema/data migration; it is not an automatic switch.

### Host integration

Only enable the endpoints the host needs. In `config/media.php`:

```php
'admin_routes_enabled' => true,
'api_routes_enabled' => true,
'admin_middleware' => ['web', 'auth'],
'api_middleware' => ['web', 'auth'],
'admin_layout' => 'Media::layouts.admin',
```

Define the `manage media` Gate (or integrate your existing authorization
system). Guest and unprivileged users remain denied. The bundled layout can
render the gallery and uploader without the host's Vite manifest, Dashboard,
or CDN. The host can replace it via configuration. The existing StudioBarg
configuration preserves its admin middleware, routes, theme and placeholder.
Existing storage paths and migrations are unchanged.

### Storage and processing

Set `MEDIA_DISK=public` or configure another Laravel disk (for example S3 with
the optional Flysystem S3 adapter). The staging disk must be **local and
accessible by the processing worker**, including in a multi-server deployment.
The final storage adapter streams originals and variants. Set
`MEDIA_PROCESSING_QUEUE` as required, run your queue worker, and configure a
persistent queue connection for real background processing. The existing
local/testing after-response behavior is supported; for a dedicated queue
set `MEDIA_DISPATCH_AFTER_RESPONSE=false`. A temporary signed URL retains the
original host. Actual S3 credentials, ACLs and signed URLs must be tested in
the deployment environment; the standalone CI does not use a real S3 account.

The standalone GitHub Actions workflow verifies Composer discovery, migrations
on SQLite/MySQL, opt-in authorization, a real WebP conversion pipeline, native
Laravel user upload, configured-disk storage and the Team integration. It
does not measure application-level LCP, memory peaks, or real cloud latency.

