<?php



namespace Studiobarg\Service\Infrastructure\Repositories;



use Illuminate\Database\Eloquent\Builder;

use Illuminate\Support\Facades\Cache;

use Illuminate\Support\Facades\Schema;

use Studiobarg\Service\Domain\Collections\PaginatedResult;

use Studiobarg\Service\Domain\Collections\ServiceCollection;

use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

use Studiobarg\Slug\Domain\Repositories\SlugRepositoryInterface;

use Studiobarg\Service\Domain\ValueObjects\ServiceStatus;

use Studiobarg\Service\Infrastructure\Models\ServiceModel;

use Studiobarg\Service\Domain\Entities\Service;

use Studiobarg\Service\Application\DTO\ServiceDTO;

use Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface;

use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;

use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;

use Illuminate\Http\UploadedFile;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Studiobarg\Service\Infrastructure\Models\ServiceSectionModel;
use Studiobarg\Service\Infrastructure\Support\ServiceSectionRevision;
use Studiobarg\Service\Infrastructure\Support\SectionMediaGuard;



class ServiceRepository implements ServiceRepositoryInterface, \Studiobarg\Service\Application\Contracts\ServiceSectionWriterInterface

{

    public function __construct(

        private ?SlugRepositoryInterface $slugRepository = null,

        private ?PublicMediaUrlResolverInterface $mediaUrlResolver = null

    ) {

    }



    public function findById(string $id, bool $withTrashed = false): ?Service

    {

        $callback = function () use ($id, $withTrashed) {

            $query = ServiceModel::with(['translations', 'tags', 'category', 'sections']);

            if ($withTrashed) {

                $query->withTrashed();

            }

            return $query->find($id);

        };



        $model = !$this->cacheEnabled() ? $callback() : Cache::remember(

            "service.id.{$id}" . ($withTrashed ? '.trashed' : ''),

            $this->cacheTtl(),

            $callback

        );



        return $model ? $this->toEntity($model) : null;

    }



    public function findBySlug(string $slug): ?Service

    {

        $slugRepo = $this->slugRepository ?? (app()->bound(SlugRepositoryInterface::class) ? app(SlugRepositoryInterface::class) : null);

        if (!$slugRepo) {

            return null;

        }



        $locale = app()->getLocale() ?: config('app.locale', 'fa');

        $slugEntity = $slugRepo->findBySlug($slug, $locale);



        if (!$slugEntity) {

            $supportedLocales = config('locale.supported', ['fa', 'en']);

            foreach ($supportedLocales as $loc) {

                if ($loc !== $locale) {

                    $slugEntity = $slugRepo->findBySlug($slug, $loc);

                    if ($slugEntity) {

                        break;

                    }

                }

            }

        }



        if (!$slugEntity || $slugEntity->getModelType() !== 'service') {

            return null;

        }



        return $this->findById($slugEntity->getModelId());

    }



    public function create(string $serviceId, array $data): \Studiobarg\Service\Application\DTO\ServiceDTO

    {

        // Build a Service entity and delegate to save()

        $service = $this->buildServiceEntityFromData($serviceId, $data);

        $saved = $this->save($service, $data);



        return $this->toDTO($saved);

    }



    public function update(string $serviceId, array $data): \Studiobarg\Service\Application\DTO\ServiceDTO

    {

        // Replace service translations; plans are synchronized by stable ID below.

        $model = ServiceModel::query()->lockForUpdate()->findOrFail($serviceId);
        if (is_string($data['sections_revision'] ?? null)) {
            ServiceSectionRevision::assertCurrent($model, $data['sections_revision']);
        }

        $model->translations()->delete();


        // Note: sections are NOT deleted here - syncSections handles them

        // with updateOrCreate to preserve media attachments



        // Rebuild entity and save

        $service = $this->buildServiceEntityFromData($serviceId, $data);

        $saved = $this->save($service, $data);



        return $this->toDTO($saved);

    }



    public function softDelete(string $serviceId): void

    {

        $model = ServiceModel::findOrFail($serviceId);

        $model->delete();

    }



    public function getTranslations(string $serviceId): array

    {

        $model = ServiceModel::withTrashed()->with('translations')->find($serviceId);

        if (!$model) {

            return [];

        }



        $translations = [];

        foreach ($model->translations as $translation) {

            $translations[$translation->locale] = [

                'title'             => $translation->title ?? '',

                'short_description' => $translation->short_description ?? '',

                'description'       => $translation->description ?? '',

            ];

        }

        return $translations;

    }



    public function save(Service $service, array $requestData = []): Service

    {

        // 1. داده‌های جدول اصلی (services)

        // توجه: فیلدهای مدیا (thumbnail, banner, gallery, icon) از اینجا حذف شدند

        // چون این مقادیر دیگر در ستون‌های دیتابیس ذخیره نمی‌شوند و Spatie آن‌ها را مدیریت می‌کند.

        $baseData = [

            'id' => $service->getId(), // پاس دادن ID برای UUID

            'status' => $service->getStatus()->value,

            'category_id' => $service->getCategoryId(),

            'video_url' => $service->getVideoUrl(), // اگر ویدیو یک لینک متنی (مثلا یوتیوب) است، اینجا می‌ماند

            'updated_at' => now(),

        ];



        // افزودن فیلدهای خاص مدل (در صورت وجود)

        $modelOnlyKeys = ['order', 'is_featured']; // icon از اینجا حذف شد

        foreach ($modelOnlyKeys as $key) {

            if (array_key_exists($key, $requestData)) {

                $baseData[$key] = $requestData[$key];

            }

        }



        $model = ServiceModel::find($service->getId());



        if (!$model) {

            // رکورد جدید

            $baseData['created_at'] = now();

            $model = ServiceModel::create($baseData);

        } else {

            // آپدیت

            $model->update($baseData);

        }



        // =========================================================

        // ذخیره فایل‌ها با Spatie Media Library روی مدل اصلی سرویس

        // =========================================================



        if ($this->isUsableUploadedFile($service->getThumbnail())) {

            $this->detachMediaCollection($model, 'featured_image');

            $model->addMedia($service->getThumbnail())->toMediaCollection('featured_image');

        } elseif (!empty($requestData['featured_image_id'])) {

            $this->syncMediaById($model, $requestData['featured_image_id'], 'featured_image');

        } elseif (array_key_exists('featured_image_id', $requestData) && empty($requestData['featured_image_id']) && request()->has('featured_image_id')) {

            $this->detachMediaCollection($model, 'featured_image');

        }



        if ($this->isUsableUploadedFile($service->getBanner())) {

            $this->detachMediaCollection($model, 'banner');

            $model->addMedia($service->getBanner())->toMediaCollection('banner');

        } elseif (!empty($requestData['banner_id'])) {

            $this->syncMediaById($model, $requestData['banner_id'], 'banner');

        } elseif (array_key_exists('banner_id', $requestData) && empty($requestData['banner_id']) && request()->has('banner_id')) {

            $this->detachMediaCollection($model, 'banner');

        }



        if ($this->isUsableUploadedFile($service->getIcon())) {

            $this->detachMediaCollection($model, 'icon');

            $model->addMedia($service->getIcon())->toMediaCollection('icon');

        } elseif (!empty($requestData['icon_id'])) {

            $this->syncMediaById($model, $requestData['icon_id'], 'icon');

        } elseif (array_key_exists('icon_id', $requestData) && empty($requestData['icon_id']) && request()->has('icon_id')) {

            $this->detachMediaCollection($model, 'icon');

        }



        if ($this->isUsableUploadedFile($service->getDemoVideo())) {

            $model->clearMediaCollection('demo_video');

            $model->addMedia($service->getDemoVideo())->toMediaCollection('demo_video');

        }



        if (is_array($service->getGallery())) {

            foreach ($service->getGallery() as $galleryItem) {

                if ($this->isUsableUploadedFile($galleryItem)) {

                    $model->addMedia($galleryItem)->toMediaCollection('gallery');

                }

            }

        }

        if (isset($requestData['gallery_ids']) && is_array($requestData['gallery_ids'])) {

            $this->syncMediaGallery($model, $requestData['gallery_ids'], 'gallery');

        }

        foreach ((array) ($requestData['hero_media_ids'] ?? []) as $heroCollection => $heroMediaId) {

            if (!in_array($heroCollection, ['hero_1', 'hero_2', 'hero_3'], true)) {

                continue;

            }

            if (!empty($heroMediaId)) {

                $this->syncMediaById($model, (string) $heroMediaId, $heroCollection);

            } else {

                $this->detachMediaCollection($model, $heroCollection);

            }

        }



        // 2. ذخیره ترجمه‌های سرویس

        $translations = $service->getTranslations();

        foreach ($translations as $locale => $translationItem) {

            $rawHero = $requestData['translations'][$locale]['hero'] ?? null;

            $heroData = is_array($rawHero) ? $this->normalizeHeroData($rawHero) : null;

            $model->translations()->updateOrCreate(

                ['locale' => $locale],

                [

                    'title'             => $translationItem['title'],

                    'short_description' => $translationItem['short_description'],

                    'description'       => $translationItem['description'],

                    'hero_data'         => $heroData,

                ]

            );

        }



        // 3. همگام‌سازی تگ‌ها (بدون تغییر)

        if (class_exists(\Studiobarg\Service\Infrastructure\Models\Tag::class) && method_exists($model, 'tags')) {

            // ... (کدهای تگ بدون تغییر)

        }

        // 5. همگام‌سازی سکشن‌ها (همراه با مدیا)

        $this->syncSections($service, $model, is_string($requestData['sections_revision'] ?? null));

        // Synchronize plans by stable IDs; a plan inquiry must survive ordinary edits.
        $this->syncPlans($service->getPlans(), $model);

        return $this->toEntity($model->fresh(['translations', 'tags', 'plans.translations', 'sections.translations', 'media']));

    }



    /**
     * Synchronize only this service's plans. Called inside the existing command transaction.
     * New rows have no ID; existing IDs must belong to this service and appear only once.
     */
    private function syncPlans(array $plans, ServiceModel $model): void
    {
        $existing = $model->plans()->get()->keyBy('id');
        $requested = [];
        foreach ($plans as $plan) {
            $id = $plan['id'] ?? null;
            if ($id === null) continue;
            if (!$existing->has($id) || isset($requested[$id])) {
                throw new \InvalidArgumentException('Invalid or duplicate service plan ID.');
            }
            $requested[$id] = true;
        }

        $kept = [];
        foreach ($plans as $index => $plan) {
            $payload = [
                'price' => $plan['price'],
                'discounted_price' => $plan['discounted_price'],
                'billing_cycle' => $plan['billing_cycle'],
                'is_contact_for_price' => $plan['is_contact_for_price'],
                'is_recommended' => $plan['is_recommended'],
                'is_active' => $plan['is_active'],
                'order' => $plan['order'] ?? $index,
            ];
            $id = $plan['id'] ?? null;
            if ($id === null) {
                $planModel = $model->plans()->create($payload);
            } else {
                $planModel = $existing->get($id);
                $planModel->fill($payload)->save();
            }
            $kept[] = $planModel->getKey();

            $locales = [];
            foreach ($plan['translations'] ?? [] as $locale => $translation) {
                $locales[] = $locale;
                $planModel->translations()->updateOrCreate(['locale' => $locale], [
                    'title' => $translation['title'],
                    'description' => $translation['description'] ?? null,
                    'button_text' => $translation['button_text'] ?? null,
                    'features' => $translation['features'] ?? null,
                ]);
            }
            $planModel->translations()->whereNotIn('locale', $locales)->delete();
        }
        // Only deliberately removed plans are deleted. Empty list intentionally removes all.
        $model->plans()->whereNotIn('id', $kept)->delete();
    }

    public function delete(string $id): bool

    {

        $model = ServiceModel::find($id);

        return $model ? $model->delete() : false;

    }



    public function paginate(int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::with(['translations', 'category'])

            ->select($this->listSelect())

            ->orderByDesc('created_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn(ServiceModel $model) => $this->toEntity($model))->toArray();



        return $this->createPaginatedResult($paginator, $entities);

    }



    public function findPublished(int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::where('status', ServiceStatus::PUBLISHED)

            ->with(['translations', 'category'])

            ->select($this->listSelect())

            ->orderByDesc('updated_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn(ServiceModel $model) => $this->toEntity($model))->toArray();



        return $this->createPaginatedResult($paginator, $entities);

    }



    public function findByCategory(string $categoryId, int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::published()

            ->where('category_id', $categoryId)

            ->with(['translations', 'category'])

            ->select($this->listSelect())

            ->orderByDesc('updated_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn(ServiceModel $model) => $this->toEntity($model))->toArray();



        return $this->createPaginatedResult($paginator, $entities);

    }



    public function search(?string $query, ?int $perPage = 20): PaginatedResult

    {

        $query = trim($query);

        $paginator = ServiceModel::published()

            ->with(['translations', 'category'])

            ->select($this->listSelect())

            ->when($query !== '', function (Builder $q) use ($query) {

                $q->whereHas('translations', function (Builder $transQuery) use ($query) {

                    $transQuery->where('title', 'like', "%{$query}%")

                        ->orWhere('short_description', 'like', "%{$query}%")

                        ->orWhere('description', 'like', "%{$query}%");

                });

            })

            ->orderByDesc('updated_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn(ServiceModel $model) => $this->toEntity($model))->toArray();



        return $this->createPaginatedResult($paginator, $entities);

    }



    public function findRelated(Service $service, int $limit = 5): ServiceCollection

    {

        $models = ServiceModel::published()

            ->where('id', '!=', $service->getId())

            ->with(['translations'])

            ->when($service->getCategoryId(), fn($q) => $q->where('category_id', $service->getCategoryId()))

            ->orderByDesc('updated_at')

            ->limit($limit)

            ->get();



        return new ServiceCollection($models->map(fn($m) => $this->toEntity($m))->toArray());

    }



    public function findPopular(int $limit = 10): ServiceCollection

    {

        // سرویس‌ها جدول بازدید ندارند، در صورت وجود ستون views از orderByDesc('views') استفاده کنید

        $models = ServiceModel::published()

            ->with(['translations'])

            ->orderByDesc('updated_at') // موقتاً براساس تاریخ

            ->limit($limit)

            ->get();



        return new ServiceCollection($models->map(fn($m) => $this->toEntity($m))->toArray());

    }



    public function findLatest(int $limit = 5): ServiceCollection

    {

        $models = ServiceModel::published()

            ->with(['translations'])

            ->orderByDesc('updated_at')

            ->limit($limit)

            ->get();



        return new ServiceCollection($models->map(fn($m) => $this->toEntity($m))->toArray());

    }



    public function searchWithFilters($query, $categoryIds, ?array $authorIds, $status, int $perPage = 20): PaginatedResult

    {

        $queryBuilder = ServiceModel::with(['translations', 'category'])->select($this->listSelect());

        if ($status !== null) {

            $queryBuilder->where('status',

                $status instanceof ServiceStatus

                    ? $status->value

                    : ($status === 1 ? 'published' : 'draft')

            );

        }

        if ($query) {

            $queryBuilder->whereHas('translations', function ($q) use ($query) {

                $q->where('title', 'like', "%{$query}%")

                    ->orWhere('short_description', 'like', "%{$query}%")

                    ->orWhere('description', 'like', "%{$query}%");

            });

        }





        if ($categoryIds) {

            $queryBuilder->whereIn('category_id', $categoryIds);

        }



        if ($authorIds && Schema::hasColumn('services', 'author_id')) {

            $queryBuilder->whereIn('author_id', $authorIds);

        }



        if ($status !== null) {

            $statusValue = $status instanceof ServiceStatus

                ? $status->value

                : ($status === 1 ? 'published' : 'draft');

            $queryBuilder->where('status', $statusValue);

        }



        $paginator = $queryBuilder->orderByDesc('created_at')->paginate($perPage);

        $entities = $paginator->getCollection()->map(fn(ServiceModel $model) => $this->toEntity($model))->toArray();



        return $this->createPaginatedResult($paginator, $entities);

    }



    public function getTrashed(int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::onlyTrashed()

            ->with(['translations'])

            ->select($this->listSelect())

            ->orderByDesc('deleted_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn(ServiceModel $model) => $this->toEntity($model))->toArray();

        return $this->createPaginatedResult($paginator, $entities);

    }



    public function restore(string $id): void

    {

        $model = ServiceModel::onlyTrashed()->find($id);

        if ($model) {

            $model->restore();

        }

    }



    public function forceDelete(string $id): void

    {

        $model = ServiceModel::onlyTrashed()->find($id);

        if ($model) {

            $model->forceDelete();

        }

    }



    public function toggleStatus(string $id): bool

    {

        $model = ServiceModel::find($id);

        if (!$model) return false;



        $model->status = $model->status->value === 'published' ? 'draft' : 'published';

        if ($model->status === 'published' && !$model->updated_at) {

            $model->updated_at = now();

        }

        return $model->save();

    }



    public function updateStatus(string $id, string $status): bool

    {

        $model = ServiceModel::find($id);

        if (!$model) return false;



        $model->status = $status;

        if ($status === 'published' && !$model->updated_at) {

            $model->updated_at = now();

        }

        return $model->save();

    }



    public function incrementViews(string $id): void

    {

        // در صورت اضافه شدن فیلد views به مایگریشن

        if (Schema::hasColumn('services', 'views')) {

            ServiceModel::where('id', $id)->increment('views');

        }

    }



    public function getServicesByAuthor(string $authorId, int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::published()

            ->when(Schema::hasColumn('services', 'author_id'), fn($q) => $q->where('author_id', $authorId))

            ->with(['translations'])

            ->orderByDesc('updated_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn($model) => $this->toEntity($model))->toArray();

        return $this->createPaginatedResult($paginator, $entities);

    }



    public function findServicesByTagSlug(string $tagSlug, int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::published()
            ->whereHas('tags.translations', fn ($query) => $query
                ->where('locale', app()->getLocale())->where('slug', $tagSlug))

            ->with(['translations', 'category'])

            ->orderByDesc('updated_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn($model) => $this->toEntity($model))->toArray();

        return $this->createPaginatedResult($paginator, $entities);

    }



    public function findPublishedByYearMonth(int $year, ?int $month, int $perPage = 20): PaginatedResult

    {

        $paginator = ServiceModel::published()

            ->whereYear('updated_at', $year)

            ->when($month, fn($q) => $q->whereMonth('updated_at', $month))

            ->with(['translations', 'category'])

            ->orderByDesc('updated_at')

            ->paginate($perPage);



        $entities = $paginator->getCollection()->map(fn($model) => $this->toEntity($model))->toArray();

        return $this->createPaginatedResult($paginator, $entities);

    }



    public function getStats(): array

    {

        return [

            'total' => ServiceModel::count(),

            'published' => ServiceModel::published()->count(),

            'draft' => ServiceModel::where('status', 'draft')->count(),

            'trashed' => ServiceModel::onlyTrashed()->count(),

        ];

    }



    // ==========================================

    // متدهای کمکی خصوصی

    // ==========================================



    /**

     * @throws \Exception

     */

    private function toEntity(ServiceModel $model): Service

    {

        // ۱. پیدا کردن ترجمه پیش‌فرض (فارسی) برای فیلدهای title و slug سطح بالا در صورت نیاز

        $faTranslation = $model->translations->firstWhere('locale', 'fa');

        $title = $faTranslation ? $faTranslation->title : null;



        $status = $model->status instanceof ServiceStatus

            ? $model->status

            : ServiceStatus::tryFrom($model->status) ?? ServiceStatus::DRAFT;



        // ۳. ساختن آبجکت Service (نام این پارامترها الان دقیقاً با Service.php برابر است)

        $service = new Service(

            id: $model->id,

            categoryId: $model->category_id,

            title: $title,

            slug: null,

            status: $status,

            createdAt: $model->created_at ? new \DateTimeImmutable($model->created_at) : null,

            updatedAt: $model->updated_at ? new \DateTimeImmutable($model->updated_at) : null,

        );



        // Set author and published_at

        $service->setAuthorId($model->author_id ?? null);

        if ($model->published_at) {

            $service->setPublishedAt(new \DateTimeImmutable($model->published_at));

        }



        // ۴. مقداردهی فایل‌های مدیا به صورت یکجا

        $service->updateMedia(

            icon: $model->icon,

            featured_image: $model->getFeaturedImageUrlAttribute(),

            banner: $model->getBannerUrlAttribute(),

            videoUrl: $model->video_url,

            gallery: is_array($model->gallery) ? $model->gallery : [],

            demo_video: $model->getDemoVideoUrlAttribute(),

            featured_image_id: $model->getFeaturedImageIdAttribute(),

            banner_id: $model->getBannerIdAttribute(),

            gallery_ids: $model->getGalleryIdsAttribute(),

            icon_id: $model->getIconIdAttribute(),

        );



        // ۵. اضافه کردن ترجمه‌های موجود در دیتابیس به Entity

        foreach ($model->translations as $translation) {

            $service->addTranslation(

                locale: $translation->locale,

                title: $translation->title,

                slug: null,

                shortDescription: $translation->short_description,

                description: $translation->description,  // <--- این خط را اضافه کنید

/*                metaTitle: $translation->meta_title ?? '',

                metaDescription: $translation->meta_description ?? '',

                metaKeywords: $translation->meta_keywords ?? []*/

            );

        }



        return $service;

    }





    private function listSelect(): array

    {

        // فقط فیلدهایی که در جدول services وجود دارند!

        return [

            'id',

            'category_id',

            'status',

            'created_at',

            'updated_at',

            'deleted_at'

        ];

    }



    private function createPaginatedResult($paginator, array $entities): PaginatedResult

    {

        return new PaginatedResult(

            new ServiceCollection($entities),

            $paginator->total(),

            $paginator->perPage(),

            $paginator->currentPage(),

            $paginator->lastPage()

        );

    }



    private function cacheEnabled(): bool

    {

        return (bool)config('service.cache.enabled', true);

    }



    private function cacheTtl(): \DateTimeInterface

    {

        return now()->addSeconds((int)config('service.cache.ttl', 3600));

    }



    private function normalizeTagNames(array $names): array

    {

        $out = [];

        foreach ($names as $name) {

            $name = trim((string)$name);

            if ($name !== '') {

                $out[] = mb_substr($name, 0, 50);

            }

        }

        return array_values(array_unique($out));

    }





    protected function syncSections(Service $serviceEntity, ServiceModel $serviceModel, bool $strictMedia = false): void
    {
        $existing = $serviceModel->sections()->pluck('id')->all();
        $kept = [];
        foreach ($serviceEntity->getSections() as $index => $data) {
            $id = $data['id'] ?? null;
            $model = $id ? $serviceModel->sections()->whereKey($id)->firstOrFail() : $serviceModel->sections()->make();
            if (!$model->exists) $model->id = (string) Str::uuid();
            $this->persistSection($model, $data, (int) $index, $strictMedia);
            $kept[] = (string) $model->id;
        }
        $serviceModel->sections()->whereIn('id', array_diff($existing, $kept))->each(fn ($section) => $this->deleteSectionModel($section));
    }

    /** Reused by aggregate writes and independent writes; never deletes other sections. */
    protected function persistSection(ServiceSectionModel $sectionModel, array $sectionData, int $index, bool $strictMedia): void
    {
        $originalSettings = is_array($sectionModel->settings) ? $sectionModel->settings : [];
        if ($strictMedia) SectionMediaGuard::check($sectionModel, $sectionData);
        $payload = [

            'type' => $sectionData['type'] ?? 'text',

            'order' => $sectionData['order'] ?? $index,

            'is_active' => $sectionData['is_active'] ?? true,

            'settings' => $sectionData['settings'] ?? [],

            'video_url' => $sectionData['video_url'] ?? null,

        ];

        // Process feature step images (Working Process)

        if (($payload['type'] ?? '') === 'features' && !empty($payload['settings']['features']) && is_array($payload['settings']['features'])) {

            $featureImages = $sectionData['feature_images'] ?? [];

            $removeFeatureImages = $sectionData['remove_feature_images'] ?? [];

            foreach ($payload['settings']['features'] as $fi => &$feat) {

                if (!is_array($feat)) {

                    $feat = ['title' => (string)$feat, 'description' => '', 'image' => null, 'image_id' => null];

                }

                // Remove existing image if requested

                if (!empty($removeFeatureImages[$fi])) {

                    $feat['image'] = null;

                    $feat['image_id'] = null;

                }

                // On independent writes, only preserve a legacy URL already stored for this row.
                if ($strictMedia && empty($feat['image_id']) && !empty($feat['image'])) {
                    $stored = $originalSettings['features'][$fi]['image'] ?? null;
                    if ($stored !== $feat['image']) $feat['image'] = null;
                }

                // Resolve Media Picker image_id cleanly

                if (!empty($feat['image_id']) && !($strictMedia && isset($featureImages[$fi]))) {

                    $resolvedUrl = $this->resolveMediaUrlById((string) $feat['image_id'], 'public');

                    if ($strictMedia && $resolvedUrl === null) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['section.media' => 'آدرس تصویر مرحله قابل دریافت نیست.']);
                    }
                    if ($resolvedUrl !== null) {

                        $feat['image'] = $resolvedUrl;

                    }

                }

                // Store new uploaded step image (guarded legacy fallback)

                if (isset($featureImages[$fi]) && $this->isUsableUploadedFile($featureImages[$fi])) {

                    $featureDisk = (string) config('media.disk', 'modules');

                    $storedPath = $featureImages[$fi]->store('services/sections/features', $featureDisk);

                    $feat['image'] = Storage::disk($featureDisk)->url($storedPath);
                    if ($strictMedia) $feat['image_id'] = null;

                }

            }

            unset($feat);

        }

        $sectionModel->fill($payload)->save();

        // Sync translations

        if (!empty($sectionData['translations'])) {

            foreach ($sectionData['translations'] as $locale => $translation) {

                $sectionModel->translations()->updateOrCreate(

                    ['locale' => $locale],

                    [

                        'title' => $translation['title'] ?? null,

                        'subtitle' => $translation['subtitle'] ?? null,

                        'description' => $translation['description'] ?? null,

                        'button_text' => $translation['button_text'] ?? null,

                        'button_link' => $translation['button_link'] ?? null,

                    ]

                );

            }

        }

        // Media: main image (section_image)

        $secImageId = $sectionData['featured_image_id'] ?? $sectionData['image_id'] ?? null;

        if (!empty($sectionData['remove_image'])) {

            $this->detachMediaCollection($sectionModel, 'section_image');

        } elseif ($this->isUsableUploadedFile($sectionData['image'] ?? null)) {

            $this->detachMediaCollection($sectionModel, 'section_image');

            $upload = $sectionModel->addMedia($sectionData['image']);
            if ($strictMedia) $upload->usingFileName(Str::uuid().'.'.$sectionData['image']->extension());
            $upload->toMediaCollection('section_image');

        } elseif (!empty($secImageId)) {

            if ((string) $sectionModel->featured_image_id !== (string) $secImageId) {
                $this->syncMediaById($sectionModel, (string) $secImageId, 'section_image', $strictMedia);
            }

        } elseif (!empty($sectionData['has_featured_image_input']) && empty($secImageId)) {

            $this->detachMediaCollection($sectionModel, 'section_image');

        }

        // Media: video file (section_video)

        if (!empty($sectionData['remove_video'])) {

            $this->detachMediaCollection($sectionModel, 'section_video');

        } elseif ($this->isUsableUploadedFile($sectionData['video'] ?? null)) {

            $this->detachMediaCollection($sectionModel, 'section_video');

            $upload = $sectionModel->addMedia($sectionData['video']);
            if ($strictMedia) $upload->usingFileName(Str::uuid().'.'.$sectionData['video']->extension());
            $upload->toMediaCollection('section_video');

        }

        // Media: gallery (section_gallery) - max 4 images

        $galleryIds = is_array($sectionData['gallery_ids'] ?? null) ? $sectionData['gallery_ids'] : [];

        if (!empty($sectionData['remove_gallery'])) {

            $this->detachMediaCollection($sectionModel, 'section_gallery');

        } elseif (!empty($galleryIds) || !empty($sectionData['has_gallery_ids_input']) || ($payload['type'] ?? '') === 'image') {

            $desired = array_values(array_map('strval', array_slice($galleryIds, 0, 4)));
            if ($sectionModel->gallery_ids !== $desired) $this->syncMediaGallery($sectionModel, $desired, 'section_gallery', $strictMedia);

        }

        if (!empty($sectionData['gallery']) && is_array($sectionData['gallery'])) {

            foreach (array_slice($sectionData['gallery'], 0, 4) as $galleryFile) {

                if ($this->isUsableUploadedFile($galleryFile)) {

                    $upload = $sectionModel->addMedia($galleryFile);
                if ($strictMedia) $upload->usingFileName(Str::uuid().'.'.$galleryFile->extension());
                $upload->toMediaCollection('section_gallery');

                }

            }

        }

    }

    protected function deleteSectionModel(ServiceSectionModel $section): void
    {
        foreach (['section_image', 'section_gallery', 'section_video'] as $collection) {
            $this->detachMediaCollection($section, $collection);
        }
        $section->translations()->delete();
        $section->delete();
    }

    public function writeSection(string $serviceId, ?string $sectionId, array $data, string $expectedRevision): array
    {
        $result = DB::transaction(function () use ($serviceId, $sectionId, $data, $expectedRevision) {
            $service = ServiceModel::query()->lockForUpdate()->findOrFail($serviceId);
            $model = $sectionId === null ? $service->sections()->make() : $service->sections()->whereKey($sectionId)->firstOrFail();
            ServiceSectionRevision::assertCurrent($service, $expectedRevision);
            if (!$model->exists) {
                $model->id = (string) Str::uuid();
                $data['order'] = $service->sections()->exists() ? ((int) $service->sections()->reorder()->max('order') + 1) : 0;
            } else {
                $data['order'] = (int) $model->order;
            }
            $this->persistSection($model, $data, $data['order'], true);
            $fresh = $model->fresh(['media']);
            $video = $fresh->getFirstMedia('section_video');
            return [
                'success' => true,
                'id' => (string) $fresh->id,
                'order' => (int) $fresh->order,
                'video' => $video ? ['name' => (string) $video->file_name, 'url' => $video->getUrl()] : null,
                'sections_revision' => ServiceSectionRevision::current($service),
            ];
        });
        $this->clearAfterSectionWrite($serviceId);
        return $result;
    }

    public function removeSection(string $serviceId, string $sectionId, string $expectedRevision): array
    {
        $result = DB::transaction(function () use ($serviceId, $sectionId, $expectedRevision) {
            $service = ServiceModel::query()->lockForUpdate()->findOrFail($serviceId);
            $section = $service->sections()->whereKey($sectionId)->firstOrFail();
            ServiceSectionRevision::assertCurrent($service, $expectedRevision);
            $this->deleteSectionModel($section);
            return ['success' => true, 'sections_revision' => ServiceSectionRevision::current($service)];
        });
        $this->clearAfterSectionWrite($serviceId);
        return $result;
    }

    private function clearAfterSectionWrite(string $serviceId): void
    {
        try {
            Cache::forget("service.id.{$serviceId}");
            Cache::forget("service.id.{$serviceId}.trashed");
            if (Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) Cache::tags(['services'])->flush();
        } catch (\Throwable $exception) {
            // The write already committed; never report it as failed just because cache invalidation failed.
            report($exception);
        }
    }


    private function toDTO(Service $service): ServiceDTO

    {

        return ServiceDTO::fromEntity($service);

    }



    private function buildServiceEntityFromData(string $serviceId, array $data): Service

    {

        $status = isset($data['status']) && $data['status'] !== ''

            ? (ServiceStatus::tryFrom($data['status']) ?? ServiceStatus::PUBLISHED)

            : ServiceStatus::PUBLISHED;



        $service = new Service(

            id: $serviceId,

            categoryId: $data['category_id'] ?? null,

            title: $data['translations'][config('app.locale', 'fa')]['title'] ?? '',

            slug: null,

            status: $status,

            createdAt: new \DateTimeImmutable(),

            updatedAt: new \DateTimeImmutable(),

        );



        // Set author

        $service->setAuthorId($data['author_id'] ?? null);



        // Add translations

        foreach ($data['translations'] ?? [] as $locale => $translation) {

            $service->addTranslation(

                locale: $locale,

                title: $translation['title'] ?? '',

                slug: null,

                shortDescription: $translation['short_description'] ?? '',

                description: $translation['description'] ?? '',

            );

        }



        // Add plans

        if (!empty($data['plans'])) {

            foreach ($data['plans'] as $index => $plan) {

                // Support both ServicePlanDTO objects and plain arrays

                if ($plan instanceof \Studiobarg\Service\Application\DTO\ServicePlanDTO) {

                    $service->addPlan(

                        price: $plan->price,

                        discountedPrice: $plan->discountedPrice,

                        billingCycle: $plan->billingCycle,

                        isContactForPrice: $plan->isContactForPrice,

                        isRecommended: $plan->isRecommended,

                        isActive: $plan->isActive,

                        order: $index,

                        translations: $plan->translations,
                        id: $plan->id,

                    );

                } else {

                    $service->addPlan(

                        price: (float) ($plan['price'] ?? 0),

                        discountedPrice: !empty($plan['discounted_price']) ? (float) $plan['discounted_price'] : null,

                        billingCycle: $plan['billing_cycle'] ?? 'monthly',

                        isContactForPrice: (bool) ($plan['is_contact_for_price'] ?? false),

                        isRecommended: (bool) ($plan['is_recommended'] ?? false),

                        isActive: (bool) ($plan['is_active'] ?? true),

                        order: $plan['order'] ?? $index,

                        translations: $plan['translations'] ?? [],
                        id: isset($plan['id']) ? (int) $plan['id'] : null,

                    );

                }

            }

        }



        // Add sections

        if (!empty($data['sections'])) {

            foreach ($data['sections'] as $section) {

                $service->addSection(

                    id: $section['id'] ?? null,

                    type: $section['type'] ?? 'text',

                    settings: $section['settings'] ?? [],

                    order: (int) ($section['order'] ?? 0),

                    isActive: (bool) ($section['is_active'] ?? true),

                    translations: $section['translations'] ?? [],

                    image: $section['image'] ?? null,

                    removeImage: (bool) ($section['remove_image'] ?? false),

                    videoUrl: $section['video_url'] ?? null,

                    gallery: $section['gallery'] ?? [],

                    removeGallery: (bool) ($section['remove_gallery'] ?? false),

                    video: $section['video'] ?? null,

                    removeVideo: (bool) ($section['remove_video'] ?? false),

                    featureImages: $section['feature_images'] ?? [],

                    removeFeatureImages: $section['remove_feature_images'] ?? [],

                    featuredImageId: $section['featured_image_id'] ?? $section['image_id'] ?? null,

                    galleryIds: $section['gallery_ids'] ?? [],

                    hasFeaturedImageInput: (bool) ($section['has_featured_image_input'] ?? false),

                    hasGalleryIdsInput: (bool) ($section['has_gallery_ids_input'] ?? false),

                );

            }

        }



        // Set media files

        $service->updateMedia(

            icon: $data['icon'] ?? null,

            featured_image: $data['featured_image'] ?? null,

            banner: $data['banner'] ?? null,

            videoUrl: $data['video_url'] ?? null,

            gallery: $data['gallery'] ?? [],

            demo_video: $data['demo_video'] ?? null,

            featured_image_id: $data['featured_image_id'] ?? null,

            banner_id: $data['banner_id'] ?? null,

            gallery_ids: $data['gallery_ids'] ?? [],

            icon_id: $data['icon_id'] ?? null,

        );



        return $service;

    }



    /**
     * Synchronize a single media item by ID to the target model and collection,
     * ensuring physical asset files and conversions are preserved.
     */
    protected function syncMediaById($model, ?string $mediaId, string $collection, bool $requireFile = false): void
    {
        if (empty($mediaId) || !class_exists(MediaModel::class)) {
            return;
        }

        $media = MediaModel::find($mediaId);
        if (!$media) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();
        $oldPath = $pathGenerator->getPath($media);
        $oldConversionsPath = $pathGenerator->getPathForConversions($media);

        // Detach other existing media in this collection back to the library instead of deleting them
        $this->detachMediaCollection($model, $collection, [(string) $media->id]);

        // Associate media with model (remembering original library owner for safe detach)
        $this->rememberLibraryOwner($media, $model->getMorphClass());
        $media->model_type = $model->getMorphClass();
        $media->model_id = (string) $model->id;
        $media->collection_name = $collection;
        $media->save();

        $model->unsetRelation('media');

        $newPath = $pathGenerator->getPath($media);
        $newConversionsPath = $pathGenerator->getPathForConversions($media);

        $this->copyMediaAssets($media, $oldPath, $oldConversionsPath, $newPath, $newConversionsPath);
        if ($requireFile && !Storage::disk($media->disk ?: (string) config('media.disk', 'modules'))->exists($newPath.$media->file_name)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['section.media' => 'انتقال فایل رسانه کامل نشد.']);
        }

        // Ensure conversions exist for target model collection when source file is present
        $disk = Storage::disk($media->disk ?: (string) config('media.disk', 'modules'));
        if (str_starts_with($media->mime_type ?? '', 'image/') && $disk->exists($newPath . $media->file_name)) {
            try {
                app(\Spatie\MediaLibrary\Conversions\FileManipulator::class)->createDerivedFiles($media);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Failed to generate conversions for media {$media->id}: " . $e->getMessage());
            }
        }
    }

    /**
     * Synchronize multiple media items (gallery) by IDs to target model and collection.
     */
    protected function syncMediaGallery($model, array $mediaIds, string $collection, bool $requireFile = false): void
    {
        if (!class_exists(MediaModel::class)) {
            return;
        }

        // Filter valid non-empty string IDs
        $mediaIds = array_values(array_filter($mediaIds, fn($id) => !empty($id)));

        // 1. Detach unselected media in this collection back to the library instead of deleting them
        $this->detachMediaCollection($model, $collection, $mediaIds);

        if (empty($mediaIds)) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();

        // 2. Attach or update order of each selected media using its real storage disk
        foreach ($mediaIds as $index => $mediaId) {
            $media = MediaModel::find($mediaId);
            if (!$media) {
                continue;
            }

            $oldPath = $pathGenerator->getPath($media);
            $oldConversionsPath = $pathGenerator->getPathForConversions($media);

            $this->rememberLibraryOwner($media, $model->getMorphClass());
            $media->model_type = $model->getMorphClass();
            $media->model_id = (string) $model->id;
            $media->collection_name = $collection;
            $media->order_column = $index + 1;
            $media->save();

            $newPath = $pathGenerator->getPath($media);
            $newConversionsPath = $pathGenerator->getPathForConversions($media);

            $this->copyMediaAssets($media, $oldPath, $oldConversionsPath, $newPath, $newConversionsPath);
            if ($requireFile && !Storage::disk($media->disk ?: (string) config('media.disk', 'modules'))->exists($newPath.$media->file_name)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['section.media' => 'انتقال فایل رسانه کامل نشد.']);
            }

            // Ensure conversions exist for target model collection when source file is present
            $disk = Storage::disk($media->disk ?: (string) config('media.disk', 'modules'));
            if (str_starts_with($media->mime_type ?? '', 'image/') && $disk->exists($newPath . $media->file_name)) {
                try {
                    app(\Spatie\MediaLibrary\Conversions\FileManipulator::class)->createDerivedFiles($media);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Failed to generate conversions for gallery media {$media->id}: " . $e->getMessage());
                }
            }
        }

        $model->unsetRelation('media');
    }

    /**
     * Copy master, next-gen, and conversion assets onto the media's real disk when moving paths.
     */
    protected function copyMediaAssets(
        MediaModel $media,
        string $fromPath,
        string $fromConversionsPath,
        string $toPath,
        string $toConversionsPath
    ): void {
        $disk = Storage::disk($media->disk ?: (string) config('media.disk', 'modules'));
        $baseName = pathinfo((string) $media->file_name, PATHINFO_FILENAME);

        $sourcePath = $fromPath;
        $sourceConversionsPath = $fromConversionsPath;

        // Fallback to uploader directory if the current path is missing the master file
        if (!$disk->exists($sourcePath . $media->file_name)) {
            $uploadedBy = $media->custom_properties['uploaded_by'] ?? null;
            if (!empty($uploadedBy)) {
                $uploaderPath = "modules/user/{$uploadedBy}/";
                if ($disk->exists($uploaderPath . $media->file_name)) {
                    $sourcePath = $uploaderPath;
                    $sourceConversionsPath = "{$uploaderPath}conversions/";
                }
            }
        }

        if ($sourcePath === $toPath && $disk->exists($toPath . $media->file_name)) {
            return;
        }

        $candidates = [
            $media->file_name,
            $baseName . '.webp',
            $baseName . '.avif',
        ];
        foreach ($candidates as $filename) {
            $from = $sourcePath . $filename;
            $to = $toPath . $filename;
            if ($disk->exists($from) && !$disk->exists($to)) {
                $disk->makeDirectory($toPath);
                $disk->copy($from, $to);
            }
        }

        if ($disk->exists($sourceConversionsPath)) {
            foreach ($disk->files($sourceConversionsPath) as $convFile) {
                $filename = basename($convFile);
                if (str_starts_with($filename, $baseName) && !$disk->exists($toConversionsPath . $filename)) {
                    $disk->makeDirectory($toConversionsPath);
                    $disk->copy($convFile, $toConversionsPath . $filename);
                }
            }
        }
    }

    protected function rememberLibraryOwner(MediaModel $media, string $targetMorphClass): void
    {
        $customProps = $media->custom_properties ?? [];
        if (
            !empty($media->model_type)
            && !empty($media->model_id)
            && $media->model_type !== $targetMorphClass
            && empty($customProps['library_model_type'])
        ) {
            $customProps['library_model_type'] = $media->model_type;
            $customProps['library_model_id'] = (string) $media->model_id;
            $media->custom_properties = $customProps;
        }
    }

    /**
     * Detach media records in a collection back to their uploader (or library owner)
     * without deleting shared library files.
     *
     * @param array<int, string> $keepIds
     */
    protected function detachMediaCollection(object $model, string $collection, array $keepIds = []): void
    {
        if (!class_exists(MediaModel::class) || !method_exists($model, 'media')) {
            return;
        }

        $query = $model->media()->where('collection_name', $collection);
        if ($keepIds !== []) {
            $query->whereNotIn('id', $keepIds);
        }

        $items = $query->get();
        if ($items->isEmpty()) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();
        $userClass = (string) config('auth.providers.users.model', 'Studiobarg\\User\\Infrastructure\\Persistence\\Models\\UserModel');

        foreach ($items as $media) {
            if (!$media instanceof MediaModel) {
                continue;
            }

            $oldPath = $pathGenerator->getPath($media);
            $oldConversionsPath = $pathGenerator->getPathForConversions($media);

            $customProps = $media->custom_properties ?? [];
            $libraryModelType = $customProps['library_model_type'] ?? null;
            $libraryModelId = $customProps['library_model_id'] ?? null;
            $uploadedBy = $customProps['uploaded_by'] ?? auth()->id() ?? null;

            if (!empty($libraryModelType) && !empty($libraryModelId)
                && (!($model instanceof ServiceSectionModel) || SectionMediaGuard::isLibraryOwner((string) $libraryModelType))) {
                $media->model_type = (string) $libraryModelType;
                $media->model_id = (string) $libraryModelId;
            } else {
                $media->model_type = $userClass !== '' ? $userClass : 'Studiobarg\\User\\Infrastructure\\Persistence\\Models\\UserModel';
                $media->model_id = !empty($uploadedBy) ? (string) $uploadedBy : '0';
            }

            $media->collection_name = 'default';
            $media->save();

            $newPath = $pathGenerator->getPath($media);
            $newConversionsPath = $pathGenerator->getPathForConversions($media);
            $this->copyMediaAssets($media, $oldPath, $oldConversionsPath, $newPath, $newConversionsPath);
        }

        $model->unsetRelation('media');
    }

    private function normalizeHeroData(array $raw): ?array
    {
        $featuresText = trim((string) ($raw['features_text'] ?? ''));
        $features = $featuresText !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $featuresText) ?: [])))
            : [];

        $normalized = array_filter([
            'badge'          => trim((string) ($raw['badge'] ?? '')),
            'title'          => trim((string) ($raw['title'] ?? '')),
            'description'    => trim((string) ($raw['description'] ?? '')),
            'features_text'  => $featuresText,
            'features'       => $features,
            'button_text'    => trim((string) ($raw['button_text'] ?? '')),
            'button_link'    => trim((string) ($raw['button_link'] ?? '')),
            'stats_title'    => trim((string) ($raw['stats_title'] ?? '')),
            'stats_number'   => trim((string) ($raw['stats_number'] ?? '')),
            'stats_subtitle' => trim((string) ($raw['stats_subtitle'] ?? '')),
        ], static fn ($value) => $value !== '' && $value !== []);

        return $normalized !== [] ? $normalized : null;
    }

    /**
     * Guard UploadedFile instances so empty temp paths on Windows/PHP 8.4 never trigger ValueError.
     */
    private function isUsableUploadedFile(mixed $file): bool
    {
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return false;
        }

        $realPath = $file->getRealPath();

        return is_string($realPath) && trim($realPath) !== '' && file_exists($realPath) && is_readable($realPath);
    }

    /**
     * Resolve a public URL (preferring WebP conversion) for a MediaModel ID.
     */
    private function resolveMediaUrlById(string $mediaId, string $conversion = 'public'): ?string
    {
        if ($mediaId === '' || !class_exists(MediaModel::class)) {
            return null;
        }

        $media = MediaModel::find($mediaId);
        if (!$media) {
            return null;
        }

        $resolver = $this->mediaUrlResolver ?? (app()->bound(PublicMediaUrlResolverInterface::class)
            ? app(PublicMediaUrlResolverInterface::class)
            : null);

        if ($resolver !== null) {
            try {
                $placeholder = (string) config('media.placeholder_url', '/front/img/all-images/single-img1.png');
                $resolved = $resolver->resolve($media, $conversion);
                if ($resolved !== '' && $resolved !== $placeholder) {
                    return $resolved;
                }
            } catch (\Throwable) {}
        }

        if (method_exists($media, 'getWebpUrl')) {
            $webpUrl = $media->getWebpUrl($conversion) ?: $media->getWebpUrl();
            if ($webpUrl !== '') {
                return $webpUrl;
            }
        }

        $url = $media->getUrl();

        return $url !== '' ? $url : null;
    }

}

