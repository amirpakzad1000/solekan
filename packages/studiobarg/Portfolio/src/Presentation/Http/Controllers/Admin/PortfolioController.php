<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Common\Application\Bus\QueryBusInterface;
use Studiobarg\Media\Infrastructure\Persistence\Models\MediaModel;
use Studiobarg\Media\Infrastructure\Support\PathGenerator\ModulesPathGenerator;
use Studiobarg\Portfolio\Application\Commands\CreatePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\DeletePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\ForceDeletePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\RestorePortfolioCommand;
use Studiobarg\Portfolio\Application\Commands\TogglePortfolioStatusCommand;
use Studiobarg\Portfolio\Application\Commands\UpdatePortfolioCommand;
use Studiobarg\Portfolio\Application\Queries\FindPortfolioByIdQuery;
use Studiobarg\Portfolio\Application\Queries\GetServicesForSelectQuery;
use Studiobarg\Portfolio\Application\Queries\GetTrashedPortfoliosQuery;
use Studiobarg\Portfolio\Application\Queries\ListPortfoliosQuery;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel;
use Studiobarg\Portfolio\Presentation\Http\Requests\StorePortfolioRequest;
use Studiobarg\Portfolio\Presentation\Http\Requests\UpdatePortfolioRequest;

class PortfolioController extends Controller
{
    use AuthorizesRequests;
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly QueryBusInterface $queryBus,
    ) {}

    // ─────────────────────────────────────────────
    // Read Actions
    // ─────────────────────────────────────────────

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PortfolioModel::class);

        $portfolios = $this->queryBus->dispatch(new ListPortfoliosQuery(
            page: (int) $request->input('page', 1),
            perPage: (int) $request->input('per_page', 20),
            search: $request->string('q')->toString() ?: null,
            serviceId: $request->filled('service_id') ? $request->string('service_id')->toString() : null,
        ));

        $services = $this->queryBus->dispatch(new GetServicesForSelectQuery());

        return view('portfolio::admin.index', compact('portfolios', 'services'));
    }

    public function create(): View
    {
        $this->authorize('create', PortfolioModel::class);

        $services = $this->queryBus->dispatch(new GetServicesForSelectQuery());

        return view('portfolio::admin.create', compact('services'));
    }

    public function edit(string $id): View
    {
        $portfolio = $this->findPortfolioOrFail($id, withTrashed: true);

        $this->authorize('update', $portfolio);

        $portfolio->load(PortfolioModel::withServiceRelations([
            'sections' => function ($query) {
                $query->orderBy('order');
            },
            'sections.translations',
            'media',
            'translations',
            'slugs',
        ]));

        $services = $this->queryBus->dispatch(new GetServicesForSelectQuery());

        return view('portfolio::admin.edit', compact('portfolio', 'services'));
    }

    public function trash(Request $request): View
    {
        $this->authorize('viewAny', PortfolioModel::class);

        $portfolios = $this->queryBus->dispatch(new GetTrashedPortfoliosQuery(
            page: (int) $request->input('page', 1),
            perPage: 15,
        ));

        return view('portfolio::admin.trash', compact('portfolios'));
    }

    // ─────────────────────────────────────────────
    // Write Actions
    // ─────────────────────────────────────────────

    public function store(StorePortfolioRequest $request): RedirectResponse
    {
        $this->authorize('create', PortfolioModel::class);

        $validated = $request->validated();

        $command = new CreatePortfolioCommand(
            title: $validated['translations']['fa']['title'],
            slug: $validated['translations']['fa']['slug'] ?? null,
            description: $validated['translations']['fa']['description'] ?? null,
            clientName: $validated['translations']['fa']['client_name'] ?? $validated['client_name'] ?? null,
            projectUrl: $validated['project_url'] ?? null,
            startDate: $validated['start_date'] ?? null,
            endDate: $validated['end_date'] ?? null,
            status: $validated['status'],
            serviceIds: $validated['service_ids'] ?? [],
            featuredImageLarge: $request->file('featured_image_large'),
            featuredImageSmall: $request->file('featured_image_small'),
            gallery: $request->file('gallery', []),
            documents: $request->file('documents', []),
            translations: $validated['translations'] ?? [],
            categoryId: $validated['category_id'] ?? null,
        );

        return $this->executeCommand(
            function () use ($command, $validated, $request) {
                $portfolio = $this->commandBus->dispatch($command);
                $portfolioId = $portfolio instanceof \Studiobarg\Portfolio\Domain\Entities\Portfolio
                    ? $portfolio->getId()
                    : (string) ($portfolio->id ?? $portfolio);

                $model = PortfolioModel::find($portfolioId);
                if ($model) {
                    $this->syncMedia($model, $request);
                }
            },
            successRoute: 'admin.portfolios.index',
            successMessage: 'نمونه‌کار با موفقیت ایجاد شد.',
            errorMessage: 'خطا در ایجاد نمونه‌کار',
        );
    }

    public function update(UpdatePortfolioRequest $request, string $id): RedirectResponse
    {
        $portfolio = $this->findPortfolioOrFail($id);

        $this->authorize('update', $portfolio);

        $validated = $request->validated();

        $command = new UpdatePortfolioCommand(
            portfolioId: $id,
            title: $validated['translations']['fa']['title'],
            slug: $validated['translations']['fa']['slug'] ?? null,
            description: $validated['translations']['fa']['description'] ?? null,
            clientName: $validated['translations']['fa']['client_name'] ?? $validated['client_name'] ?? null,
            projectUrl: $validated['project_url'] ?? null,
            startDate: $validated['start_date'] ?? null,
            endDate: $validated['end_date'] ?? null,
            status: $validated['status'],
            serviceIds: $validated['service_ids'] ?? [],
            featuredImageLarge: $request->file('featured_image_large'),
            featuredImageSmall: $request->file('featured_image_small'),
            gallery: $request->file('gallery', []),
            documents: $request->file('documents', []),
            translations: $validated['translations'] ?? [],
            categoryId: $validated['category_id'] ?? null,
        );

        return $this->executeCommand(
            function () use ($command, $portfolio, $validated, $request) {
                $this->commandBus->dispatch($command);
                $this->syncMedia($portfolio, $request);
            },
            successRoute: 'admin.portfolios.index',
            successMessage: 'نمونه‌کار با موفقیت ویرایش شد.',
            errorMessage: 'خطا در ویرایش نمونه‌کار',
            withInput: true,
        );
    }

    public function destroy(string $id): RedirectResponse
    {
        $portfolio = $this->findPortfolioOrFail($id);

        $this->authorize('delete', $portfolio);

        return $this->executeCommand(
            fn () => $this->commandBus->dispatch(new DeletePortfolioCommand(portfolioId: $id)),
            successRoute: 'admin.portfolios.index',
            successMessage: 'نمونه‌کار به سطل زباله منتقل شد.',
            errorMessage: 'خطا در حذف نمونه‌کار',
            errorRoute: 'admin.portfolios.index',
        );
    }

    public function restore(string $id): RedirectResponse
    {
        $portfolio = $this->findPortfolioOrFail($id, withTrashed: true);

        $this->authorize('restore', $portfolio);

        return $this->executeCommand(
            fn () => $this->commandBus->dispatch(new RestorePortfolioCommand(portfolioId: $id)),
            successRoute: 'admin.portfolios.trash',
            successMessage: 'نمونه‌کار با موفقیت بازگردانی شد.',
            errorMessage: 'خطا در بازگردانی نمونه‌کار',
            errorRoute: 'admin.portfolios.trash',
        );
    }

    public function forceDelete(string $id): RedirectResponse
    {
        $portfolio = $this->findPortfolioOrFail($id, withTrashed: true);

        $this->authorize('forceDelete', $portfolio);

        return $this->executeCommand(
            fn () => $this->commandBus->dispatch(new ForceDeletePortfolioCommand(portfolioId: $id)),
            successRoute: 'admin.portfolios.trash',
            successMessage: 'نمونه‌کار برای همیشه حذف شد.',
            errorMessage: 'خطا در حذف کامل نمونه‌کار',
            errorRoute: 'admin.portfolios.trash',
        );
    }

    public function toggleStatus(string $id): RedirectResponse
    {
        $portfolio = $this->findPortfolioOrFail($id);

        $this->authorize('update', $portfolio);

        return $this->executeCommand(
            fn () => $this->commandBus->dispatch(new TogglePortfolioStatusCommand(portfolioId: $id)),
            successMessage: 'وضعیت نمونه‌کار تغییر یافت.',
            errorMessage: 'خطا در تغییر وضعیت',
            useBack: true,
        );
    }

    // ─────────────────────────────────────────────
    // Private Helpers
    // ─────────────────────────────────────────────

    /**
     * Find a portfolio by ID or abort with 404.
     */
    private function findPortfolioOrFail(string $id, bool $withTrashed = false): PortfolioModel
    {
        $portfolio = $this->queryBus->dispatch(new FindPortfolioByIdQuery(
            id: $id,
            withTrashed: $withTrashed,
        ));

        if ($portfolio === null) {
            abort(404);
        }

        return $portfolio;
    }

    /**
     * Execute a command with centralized exception handling.
     */
    private function executeCommand(
        callable $action,
        ?string $successRoute = null,
        string $successMessage = '',
        string $errorMessage = '',
        ?string $errorRoute = null,
        bool $withInput = false,
        bool $useBack = false,
    ): RedirectResponse {
        try {
            $action();

            $redirect = $useBack
                ? redirect()->back()
                : redirect()->route($successRoute);

            return $redirect->with('success', $successMessage);
        } catch (\Exception $e) {
            $redirect = $useBack
                ? redirect()->back()
                : ($errorRoute
                    ? redirect()->route($errorRoute)
                    : redirect()->back());

            if ($withInput) {
                $redirect = $redirect->withInput();
            }

            return $redirect->with('error', $errorMessage . ': ' . $e->getMessage());
        }
    }

    /**
     * Synchronize media attachments from request (Media Selector IDs and fallback direct files).
     */
    private function syncMedia(PortfolioModel $portfolio, Request $request): void
    {
        // 1. Featured Image Large
        if ($request->hasFile('featured_image_large')) {
            $portfolio->clearMediaCollection('featured_image_large');
            $portfolio->addMediaFromRequest('featured_image_large')
                ->toMediaCollection('featured_image_large');
        } elseif ($request->filled('featured_image_large_id')) {
            $this->syncMediaById($portfolio, (string) $request->input('featured_image_large_id'), 'featured_image_large');
        } elseif ($request->has('featured_image_large_id') && empty($request->input('featured_image_large_id'))) {
            $portfolio->clearMediaCollection('featured_image_large');
        }

        // 2. Featured Image Small
        if ($request->hasFile('featured_image_small')) {
            $portfolio->clearMediaCollection('featured_image_small');
            $portfolio->addMediaFromRequest('featured_image_small')
                ->toMediaCollection('featured_image_small');
        } elseif ($request->filled('featured_image_small_id')) {
            $this->syncMediaById($portfolio, (string) $request->input('featured_image_small_id'), 'featured_image_small');
        } elseif ($request->has('featured_image_small_id') && empty($request->input('featured_image_small_id'))) {
            $portfolio->clearMediaCollection('featured_image_small');
        }

        // 3. Gallery
        if ($request->has('gallery_ids')) {
            $galleryIds = $request->input('gallery_ids');
            if (is_array($galleryIds) && !empty($galleryIds)) {
                $this->syncMediaGallery($portfolio, $galleryIds, 'gallery');
            } else {
                $portfolio->clearMediaCollection('gallery');
            }
        }

        if ($request->hasFile('gallery')) {
            foreach ((array) $request->file('gallery') as $file) {
                if ($file instanceof \Illuminate\Http\UploadedFile) {
                    $portfolio->addMedia($file)->toMediaCollection('gallery');
                }
            }
        }
    }

    /**
     * Attach or reassign a single media record by ID to a model collection.
     */
    private function syncMediaById(PortfolioModel $model, ?string $mediaId, string $collection): void
    {
        if (empty($mediaId)) {
            return;
        }

        $media = MediaModel::find($mediaId);
        if (!$media) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();
        $oldPath = $pathGenerator->getPath($media);
        $oldConversionsPath = $pathGenerator->getPathForConversions($media);

        // Detach/delete other existing media in this collection for this model
        $model->media()
            ->where('collection_name', $collection)
            ->where('id', '!=', $media->id)
            ->delete();

        // Associate media with model
        $media->model_type = $model->getMorphClass();
        $media->model_id = (string) $model->id;
        $media->collection_name = $collection;
        $media->save();

        $newPath = $pathGenerator->getPath($media);
        $newConversionsPath = $pathGenerator->getPathForConversions($media);

        // If storage directory path changed, physically copy files
        if ($oldPath !== $newPath) {
            $disk = Storage::disk($media->disk);
            $baseName = pathinfo($media->file_name, PATHINFO_FILENAME);

            $candidates = [
                $media->file_name,
                $baseName . '.webp',
                $baseName . '.avif',
            ];
            foreach ($candidates as $filename) {
                $from = $oldPath . $filename;
                $to   = $newPath . $filename;
                if ($disk->exists($from)) {
                    $disk->makeDirectory($newPath);
                    $disk->copy($from, $to);
                }
            }

            if ($disk->exists($oldConversionsPath)) {
                $conversionFiles = $disk->files($oldConversionsPath);
                foreach ($conversionFiles as $convFile) {
                    $filename = basename($convFile);
                    if (str_starts_with($filename, $baseName)) {
                        $from = $convFile;
                        $to   = $newConversionsPath . $filename;
                        $disk->makeDirectory($newConversionsPath);
                        $disk->copy($from, $to);
                    }
                }
            }
        }
    }

    /**
     * Attach or reassign multiple media records by ID to a model gallery collection.
     */
    private function syncMediaGallery(PortfolioModel $model, array $mediaIds, string $collection): void
    {
        $mediaIds = array_values(array_filter($mediaIds, fn($id) => !empty($id)));

        // 1. Delete media in this collection that are no longer in mediaIds
        $model->media()
            ->where('collection_name', $collection)
            ->whereNotIn('id', $mediaIds)
            ->delete();

        if (empty($mediaIds)) {
            return;
        }

        $pathGenerator = new ModulesPathGenerator();

        // 2. Attach or update order of each selected media
        foreach ($mediaIds as $index => $mediaId) {
            $media = MediaModel::find($mediaId);
            if (!$media) {
                continue;
            }

            $oldPath = $pathGenerator->getPath($media);
            $oldConversionsPath = $pathGenerator->getPathForConversions($media);

            $media->model_type = $model->getMorphClass();
            $media->model_id = (string) $model->id;
            $media->collection_name = $collection;
            $media->order_column = $index + 1;
            $media->save();

            $newPath = $pathGenerator->getPath($media);
            $newConversionsPath = $pathGenerator->getPathForConversions($media);

            if ($oldPath !== $newPath) {
                $disk = Storage::disk($media->disk);
                $baseName = pathinfo($media->file_name, PATHINFO_FILENAME);

                $candidates = [
                    $media->file_name,
                    $baseName . '.webp',
                    $baseName . '.avif',
                ];
                foreach ($candidates as $filename) {
                    $from = $oldPath . $filename;
                    $to   = $newPath . $filename;
                    if ($disk->exists($from)) {
                        $disk->makeDirectory($newPath);
                        $disk->copy($from, $to);
                    }
                }

                if ($disk->exists($oldConversionsPath)) {
                    $conversionFiles = $disk->files($oldConversionsPath);
                    foreach ($conversionFiles as $convFile) {
                        $filename = basename($convFile);
                        if (str_starts_with($filename, $baseName)) {
                            $from = $convFile;
                            $to   = $newConversionsPath . $filename;
                            $disk->makeDirectory($newConversionsPath);
                            $disk->copy($from, $to);
                        }
                    }
                }
            }
        }
    }
}
