<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Service\Application\Contracts\ServiceSectionWriterInterface;
use Studiobarg\Service\Infrastructure\Models\ServiceModel;
use Studiobarg\Service\Presentation\Http\Requests\SaveServiceSectionRequest;

final class ServiceSectionController extends Controller
{
    public function store(SaveServiceSectionRequest $request, ServiceModel $service, ServiceSectionWriterInterface $writer): JsonResponse
    {
        return response()->json($writer->writeSection((string) $service->id, null, $request->sectionData(), $request->validated('sections_revision')), 201);
    }

    public function update(SaveServiceSectionRequest $request, ServiceModel $service, string $section, ServiceSectionWriterInterface $writer): JsonResponse
    {
        return response()->json($writer->writeSection((string) $service->id, $section, $request->sectionData(), $request->validated('sections_revision')));
    }

    public function destroy(Request $request, ServiceModel $service, string $section, ServiceSectionWriterInterface $writer): JsonResponse
    {
        Gate::authorize('update', $service);
        $data = $request->validate(['sections_revision' => ['required','string','size:64','regex:/^[a-f0-9]{64}$/']]);
        return response()->json($writer->removeSection((string) $service->id, $section, $data['sections_revision']));
    }
}
