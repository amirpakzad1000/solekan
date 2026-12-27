<?php

namespace Studiobarg\Service\Presentation\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Service\Application\Commands\CreateService\CreateServiceCommand;
use Studiobarg\Service\Application\Handlers\CreateServiceCommandHandler;
use Studiobarg\Service\Application\Commands\DeleteService\DeleteServiceCommand;
use Studiobarg\Service\Application\Handlers\DeleteServiceCommandHandler;
use Studiobarg\Service\Application\Commands\RestoreService\RestoreServiceCommand;
use Studiobarg\Service\Application\Handlers\RestoreServiceCommandHandler;
use Studiobarg\Service\Application\Commands\UpdateService\UpdateServiceCommand;
use Studiobarg\Service\Application\Handlers\UpdateServiceCommandHandler;
use Studiobarg\Service\Application\DTO\ServicePlanDTO;
use Studiobarg\Service\Application\Contracts\ServiceTeamMembersQueryInterface;
use Studiobarg\Service\Application\Queries\GetServiceDetail\GetServiceDetailQuery;
use Studiobarg\Service\Application\Queries\GetServiceDetail\GetServiceDetailQueryHandler;
use Studiobarg\Service\Application\Queries\GetServicesList\GetServicesListQuery;
use Studiobarg\Service\Application\Queries\GetServicesList\GetServicesListQueryHandler;
use Studiobarg\Service\Application\Queries\GetTrashedServices\GetTrashedServicesQuery;
use Studiobarg\Service\Application\Queries\GetTrashedServices\GetTrashedServicesQueryHandler;
use Studiobarg\Service\Http\Requests\UpdateServiceRequest;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;
use Studiobarg\Service\Presentation\Http\Requests\StoreServiceRequest;

class AdminServiceController extends Controller
{
    // === بخش Query (خواندن) ===
    public function index(Request $request, GetServicesListQueryHandler $handler)
    {
        Gate::authorize('viewAny', ServiceModel::class);

        $query = new GetServicesListQuery(
            locale: app()->getLocale(),
            search: $request->query('search'),
            categoryId: $request->query('category_id'),
            tagIds: $request->query('tag_ids', []),
            perPage: $request->query('per_page', 15)
        );

        $services = $handler->handle($query);

        return view('service::admin.services.index', compact('services'));
    }

    public function create()
    {
        Gate::authorize('create', ServiceModel::class);

        // یک نمونه خالی از مدل ارسال می‌کنیم تا در ویوها (مثل شرط $service->exists) خطایی دریافت نکنیم
        $service = new ServiceModel();

        $actionRoute = route('admin.services.store');
        $method = 'POST';
        $formUid = uniqid();

        $relatedServiceOptions = $this->relatedServiceOptions();
        $teamMemberOptions = $this->teamMemberOptions();
        return view('service::admin.services.create', compact('service', 'actionRoute', 'method', 'formUid', 'relatedServiceOptions', 'teamMemberOptions'));
    }

    public function store(StoreServiceRequest $request, CreateServiceCommandHandler $handler)
    {
        Gate::authorize('create', ServiceModel::class);

        $planDTOs = $this->planDTOs($request->input('plans', []) ?? []);
        $validated = $request->validated();
        $data = $this->prepareCommandData($validated, $request);

        $command = new CreateServiceCommand(
            categoryId: $validated['category_id'],
            authorId: auth()->id(),
            translations: $data['translations'],
            sections: $data['sections'],
            plans: $planDTOs,
            status: $validated['status'] ?? 'published',
            icon: $request->file('icon'),
            featured_image: $request->file('featured_image'),
            banner: $request->file('banner'),
            demo_video: $request->file('demo_video'),
            videoUrl: $validated['video_url'] ?? null,
            gallery: $request->file('gallery', []),
            gallery_ids: $validated['gallery_ids'] ?? $request->input('gallery_ids', []),
            featured_image_id: $validated['featured_image_id'] ?? $request->input('featured_image_id'),
            banner_id: $validated['banner_id'] ?? $request->input('banner_id'),
            icon_id: $validated['icon_id'] ?? $request->input('icon_id'),
            heroMediaIds: $data['heroMediaIds']
        );

        $handler->handle($command);
        return redirect()->route('admin.services.index')->with('success', 'سرویس با موفقیت ایجاد شد.');
    }

    public function edit($id, GetServiceDetailQueryHandler $handler)
    {
        $serviceModel = $id instanceof ServiceModel ? $id : (ServiceModel::find($id) ?? new ServiceModel());
        Gate::authorize('update', $serviceModel);

        $query = GetServiceDetailQuery::forEdit((string) $serviceModel->id);
        $service = $handler->handle($query);

        $actionRoute = route('admin.services.update', $service->id);
        $method = 'PUT';
        $formUid = uniqid();

        $relatedServiceOptions = $this->relatedServiceOptions((string) $service->id);
        $teamMemberOptions = $this->teamMemberOptions();
        return view('service::admin.services.edit', compact('service', 'actionRoute', 'method', 'formUid', 'relatedServiceOptions', 'teamMemberOptions'));
    }


    private function teamMemberOptions(): array
    {
        if (!app()->bound(ServiceTeamMembersQueryInterface::class)) return [];
        try {
            return app(ServiceTeamMembersQueryInterface::class)->options();
        } catch (\Throwable $exception) {
            report($exception);
            return [];
        }
    }

    /** Labels for optional manually curated content-section links (never a public query). */
    private function relatedServiceOptions(?string $currentId = null): array
    {
        return ServiceModel::query()
            ->when($currentId, fn ($query) => $query->where('id', '<>', $currentId))
            ->with(['translations'])
            ->orderBy('order')->orderBy('id')->get()
            ->mapWithKeys(function (ServiceModel $item) {
                $title = $item->translations->firstWhere('locale', 'fa')?->title
                    ?: $item->translations->firstWhere('locale', 'en')?->title;
                return [(string) $item->id => $title ?: (string) $item->id];
            })->all();
    }

    public function update(UpdateServiceRequest $request, $id, UpdateServiceCommandHandler $handler)
    {
        $serviceModel = $id instanceof ServiceModel ? $id : (ServiceModel::find($id) ?? new ServiceModel());
        Gate::authorize('update', $serviceModel);

        $submitted = $request->input('plans');
        // A missing plan payload is not an instruction to delete all existing plans.
        // An explicitly submitted [] still removes them, as requested by the administrator.
        $planDTOs = is_array($submitted)
            ? $this->planDTOs($submitted)
            : $serviceModel->plans()->with('translations')->get()->map(fn ($plan) => new ServicePlanDTO(
                price: (float) $plan->price,
                discountedPrice: $plan->discounted_price === null ? null : (float) $plan->discounted_price,
                billingCycle: $plan->billing_cycle ?? 'monthly',
                isActive: (bool) $plan->is_active,
                isContactForPrice: (bool) $plan->is_contact_for_price,
                isRecommended: (bool) $plan->is_recommended,
                translations: $plan->translations->keyBy('locale')->map(fn ($translation) => [
                    'title' => $translation->title,
                    'description' => $translation->description,
                    'button_text' => $translation->button_text,
                    'features' => $translation->features,
                ])->all(),
                id: (int) $plan->id,
            ))->all();
        $validated = $request->validated();
        $data = $this->prepareCommandData($validated, $request);
        $command = new UpdateServiceCommand(
            id: (string) $serviceModel->id,
            categoryId: $validated['category_id'],
            authorId: auth()->id(),
            translations: $data['translations'],
            sections: $data['sections'],
            plans: $planDTOs,
            status: $validated['status'] ?? 'published',
            icon: $request->file('icon'),
            featured_image: $request->file('featured_image'),
            banner: $request->file('banner'),
            demo_video: $request->file('demo_video'),
            videoUrl: $validated['video_url'] ?? null,
            gallery: $request->file('gallery', []),
            gallery_ids: $validated['gallery_ids'] ?? $request->input('gallery_ids', []),
            featured_image_id: $validated['featured_image_id'] ?? $request->input('featured_image_id'),
            banner_id: $validated['banner_id'] ?? $request->input('banner_id'),
            icon_id: $validated['icon_id'] ?? $request->input('icon_id'),
            heroMediaIds: $data['heroMediaIds'],
            sectionsRevision: $validated['sections_revision'] ?? null,
        );

        $handler->handle($command);
        return redirect()->route('admin.services.index')->with('success', 'سرویس با موفقیت بروزرسانی شد.');
    }

    /**
     * نمایش جزئیات یک سرویس (Show)
     */
    public function show($id, GetServiceDetailQueryHandler $handler)
    {
        $serviceModel = $id instanceof ServiceModel ? $id : (ServiceModel::find($id) ?? new ServiceModel());
        Gate::authorize('view', $serviceModel);

        $query = GetServiceDetailQuery::forShow($id);
        $service = $handler->handle($query);

        return view('service::admin.services.show', compact('service'));
    }

    /**
     * حذف یک سرویس (Destroy)
     */
    public function destroy($id, DeleteServiceCommandHandler $handler)
    {
        $serviceModel = $id instanceof ServiceModel ? $id : (ServiceModel::find($id) ?? new ServiceModel());
        Gate::authorize('delete', $serviceModel);

        try {
            // ساخت Command مربوط به حذف
            $command = new DeleteServiceCommand(serviceId: $id, forceDelete: false);

            // پاس دادن Command به Handler برای انجام عملیات حذف
            $handler->handle($command);

            return redirect()->route('admin.services.index')
                ->with('success', 'سرویس با موفقیت حذف شد.');

        } catch (\Exception $e) {
            \Log::error('خطا در حذف سرویس: ' . $e->getMessage());

            return redirect()->route('admin.services.index')
                ->with('error', 'سرویس پیدا نشد یا خطایی در حذف آن رخ داد.');
        }
    }


    # لیست سرویس‌های حذف‌شده
    public function trash(GetTrashedServicesQueryHandler $handler)
    {
        Gate::authorize('viewAny', ServiceModel::class);

        $query = new GetTrashedServicesQuery(perPage: 15);
        $services = $handler->handle($query);

        return view('service::admin.services.trash', compact('services'));
    }

    public function forceDelete(Request $request, string $id, DeleteServiceCommandHandler $handler): RedirectResponse
    {
        $serviceModel = ServiceModel::withTrashed()->find($id) ?? new ServiceModel();
        Gate::authorize('delete', $serviceModel);

        try {
            // استفاده از Handler برای حذف دائمی با فلگ forceDelete
            $command = new DeleteServiceCommand(serviceId: $id, forceDelete: true);
            $handler->handle($command);

            return redirect()->route('admin.services.trash')
                ->with('success', 'سرویس با موفقیت برای همیشه حذف شد.');

        } catch (\Exception $e) {
            // لاگ کردن خطای واقعی برای دیباگ (اختیاری اما به شدت پیشنهاد می‌شود)
            \Log::error('Force Delete Service Error: ' . $e->getMessage());

            return redirect()->route('admin.services.trash')
                ->with('error', 'خطا در حذف کامل سرویس. لطفاً دوباره تلاش کنید.');
        }
    }

    # بازگردانی از سطل زباله
    public function restore(string $id, RestoreServiceCommandHandler $handler): RedirectResponse
    {
        $serviceModel = ServiceModel::withTrashed()->find($id) ?? new ServiceModel();
        Gate::authorize('update', $serviceModel);

        // نکته مهم: int $id به string $id تغییر یافت چون شناسه‌ها UUID هستند
        try {
            // ساخت Command مربوط به بازگردانی
            $command = new RestoreServiceCommand(serviceId: $id);

            // پاس دادن Command به Handler
            $handler->handle($command);

            return redirect()->route('admin.services.trash')
                ->with('success', 'سرویس با موفقیت بازگردانی شد.');

        } catch (\Exception $e) {
            \Log::error('خطا در بازگردانی سرویس: ' . $e->getMessage());

            return redirect()->route('admin.services.trash')
                ->with('error', 'خطا در بازگردانی سرویس رخ داد.');
        }
    }

    /** @return list<ServicePlanDTO> */
    private function planDTOs(array $plans): array
    {
        $result = [];
        foreach ($plans as $plan) {
            $discount = $plan['discounted_price'] ?? null;
            $planId = $plan['id'] ?? null;
            $result[] = new ServicePlanDTO(
                price: (float) $plan['price'],
                discountedPrice: $discount === null || $discount === '' ? null : (float) $discount,
                billingCycle: $plan['billing_cycle'] ?? 'monthly',
                isActive: (bool) ($plan['is_active'] ?? true),
                isContactForPrice: (bool) ($plan['is_contact_for_price'] ?? false),
                isRecommended: (bool) ($plan['is_recommended'] ?? false),
                // Use the normalized input to preserve legacy scalar features and feature_key.
                translations: $plan['translations'],
                id: $planId === null || $planId === '' ? null : (int) $planId,
            );
        }
        return $result;
    }

    private function prepareCommandData(array $validatedData, ?\Illuminate\Http\Request $request = null): array
    {
        // ۲. ادغام داده‌های سئو درون آرایه ترجمه‌ها
        $translations = $validatedData['translations'] ?? [];
        $seo = $validatedData['seo'] ?? [];
        foreach (['fa', 'en'] as $locale) {
            if (isset($translations[$locale])) {
                $translations[$locale]['meta_title'] = $seo[$locale]['meta_title'] ?? $seo["meta_title_{$locale}"] ?? '';
                $translations[$locale]['meta_description'] = $seo[$locale]['meta_description'] ?? $seo["meta_description_{$locale}"] ?? '';
                $translations[$locale]['keywords'] = $seo[$locale]['meta_keywords'] ?? $seo["meta_keywords_{$locale}"] ?? [];
                $translations[$locale]['robots'] = $seo[$locale]['robots'] ?? $seo['robots'] ?? 'index,follow';
                if (!empty($translations[$locale]['slug'])) {
                    // Slug directly from form translation
                } elseif (!empty($seo[$locale]['slug'])) {
                    $translations[$locale]['slug'] = $seo[$locale]['slug'];
                } elseif (!empty($seo["slug_{$locale}"])) {
                    $translations[$locale]['slug'] = $seo["slug_{$locale}"];
                }
            }
        }

        // ۳. اتصال فایل‌های آپلودی section ها (image, gallery, video) از request
        $sections = $validatedData['sections'] ?? [];
        if ($request) {
            foreach ($sections as $idx => &$sectionData) {
                // Single image
                $sectionData['image'] = $request->file("sections.{$idx}.image");
                $sectionData['featured_image_id'] = $request->input("sections.{$idx}.featured_image_id") ?? $request->input("sections.{$idx}.image_id") ?? ($sectionData['featured_image_id'] ?? null);
                $sectionData['has_featured_image_input'] = $request->has("sections.{$idx}.featured_image_id") || $request->has("sections.{$idx}.image_id");
                // Video upload file (for video type)
                $sectionData['video'] = $request->file("sections.{$idx}.video");
                // Remove video flag
                $sectionData['remove_video'] = $request->boolean("sections.{$idx}.remove_video");
                // Gallery files (for image type)
                $sectionData['gallery'] = $request->file("sections.{$idx}.gallery", []);
                $sectionData['gallery_ids'] = $request->input("sections.{$idx}.gallery_ids", []);
                $sectionData['has_gallery_ids_input'] = $request->has("sections.{$idx}.gallery_ids");
                // Video URL from validated data (already present)
                $sectionData['video_url'] = $sectionData['video_url'] ?? null;
                // Feature step images & removal flags
                $sectionData['feature_images'] = $request->file("sections.{$idx}.feature_images", []);
                $sectionData['remove_feature_images'] = $request->input("sections.{$idx}.remove_feature_images", []);
            }
            unset($sectionData);
        }

        $heroMediaIds = [];
        foreach (['hero_1' => 'hero_image_id', 'hero_2' => 'hero_image_2_id', 'hero_3' => 'hero_image_3_id'] as $collection => $field) {
            if ($request && ($request->has($field) || array_key_exists($field, $validatedData))) {
                $heroMediaIds[$collection] = $validatedData[$field] ?? $request->input($field);
            }
        }

        return [
            'translations' => $translations,
            'sections' => $sections,
            'heroMediaIds' => $heroMediaIds,
        ];
    }

    public function mediaIndex(ServiceModel $service): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
    {
        $media = $service->getMedia();
        return view('service::admin.services.media', compact('service', 'media'));
    }

    public function mediaStore(Request $request, ServiceModel $service): RedirectResponse
    {
        try {
            $collection = $request->string('collection')->toString() ?: 'gallery';
            $rules = $this->mediaService->getValidationRules($collection);
            $request->validate($rules);

            $this->mediaService->addMediaToCollection($service, $request->file('file'), $collection);

            return back()->with('success', 'فایل با موفقیت بارگذاری شد');
        } catch (\Exception $e) {
            return back()->with('error', 'خطا در بارگذاری فایل: ' . $e->getMessage());
        }
    }

}
