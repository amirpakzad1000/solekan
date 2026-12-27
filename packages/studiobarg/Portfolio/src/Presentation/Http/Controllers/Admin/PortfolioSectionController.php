<?php

declare(strict_types=1);

namespace Studiobarg\Portfolio\Presentation\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Portfolio\Application\Commands\AddSectionCommand;
use Studiobarg\Portfolio\Application\Commands\DeleteSectionCommand;
use Studiobarg\Portfolio\Application\Commands\ReorderSectionsCommand;
use Studiobarg\Portfolio\Application\Commands\UpdateSectionCommand;
use Studiobarg\Portfolio\Application\Services\PortfolioSectionFormHandlerInterface;
use Studiobarg\Portfolio\Infrastructure\Models\PortfolioSectionModel;
use Studiobarg\Portfolio\Presentation\Http\Requests\StoreSectionRequest;
use Studiobarg\Portfolio\Presentation\Http\Requests\UpdateSectionRequest;

class PortfolioSectionController extends Controller
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly PortfolioSectionFormHandlerInterface $formHandler,
    ) {}

    public function store(StoreSectionRequest $request, string $portfolioId): JsonResponse|RedirectResponse
    {
        $processed = $this->formHandler->processFormData($request->all());
        if (!$processed->isValid) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['errors' => $processed->errors], 422);
            }
            return redirect()->back()->withErrors($processed->errors)->withInput();
        }

        $command = new AddSectionCommand(
            portfolioId:      $portfolioId,
            type:             $processed->type,
            image:            $processed->image,
            videoUrl:         $processed->videoUrl,
            metadata:         $processed->metadata,
            status:           $processed->status,
            translations:     $processed->translations,
            imageId:          $request->input('content.image_id') ?? $request->input('image_id'),
            galleryIds:       $request->input('content.gallery_ids') ?? $request->input('gallery_ids'),
            subImage1Id:      $request->input('sub_image_1_id'),
            subImage2Id:      $request->input('sub_image_2_id'),
            subImage3Id:      $request->input('sub_image_3_id'),
            videoThumbnailId: $request->input('video_thumbnail_id'),
        );

        $this->commandBus->dispatch($command);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'بخش با موفقیت اضافه شد.'], 200);
        }

        return redirect()->back()->with('success', 'بخش با موفقیت اضافه شد.');
    }

    public function update(UpdateSectionRequest $request, string $portfolioId, string $sectionId): JsonResponse|RedirectResponse
    {
        $existingSection = PortfolioSectionModel::find($sectionId);
        $requestData = $request->all();
        if ($existingSection && is_array($existingSection->metadata)) {
            $requestData['metadata'] = array_merge($existingSection->metadata, $requestData['metadata'] ?? []);
        }

        $processed = $this->formHandler->processFormData($requestData);
        if (!$processed->isValid) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['errors' => $processed->errors], 422);
            }
            return redirect()->back()->withErrors($processed->errors)->withInput();
        }

        $command = new UpdateSectionCommand(
            portfolioId:      $portfolioId,
            sectionId:        $sectionId,
            type:             $processed->type,
            image:            $processed->image,
            videoUrl:         $processed->videoUrl,
            metadata:         $processed->metadata,
            status:           $processed->status,
            translations:     $processed->translations,
            imageId:          $request->input('content.image_id') ?? $request->input('image_id'),
            galleryIds:       $request->input('content.gallery_ids') ?? $request->input('gallery_ids'),
            subImage1Id:      $request->input('sub_image_1_id'),
            subImage2Id:      $request->input('sub_image_2_id'),
            subImage3Id:      $request->input('sub_image_3_id'),
            videoThumbnailId: $request->input('video_thumbnail_id'),
        );

        $this->commandBus->dispatch($command);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => 'بخش با موفقیت ویرایش شد.'], 200);
        }

        return redirect()->back()->with('success', 'بخش با موفقیت ویرایش شد.');
    }

    public function destroy(string $portfolioId, string $sectionId): RedirectResponse
    {
        $this->commandBus->dispatch(new DeleteSectionCommand(
            portfolioId: $portfolioId,
            sectionId:   $sectionId,
        ));

        return redirect()->back()->with('success', 'بخش با موفقیت حذف شد.');
    }

    public function reorder(Request $request, string $portfolioId): RedirectResponse
    {
        $request->validate([
            'ordered_ids'   => ['required', 'array'],
            'ordered_ids.*' => ['required', 'string'],
        ]);

        $this->commandBus->dispatch(new ReorderSectionsCommand(
            portfolioId:       $portfolioId,
            orderedSectionIds: $request->input('ordered_ids'),
        ));

        return redirect()->back()->with('success', 'ترتیب بخش‌ها با موفقیت بروزرسانی شد.');
    }
}
