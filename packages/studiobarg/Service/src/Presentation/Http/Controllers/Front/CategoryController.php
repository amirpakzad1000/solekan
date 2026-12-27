<?php

namespace Studiobarg\Service\Presentation\Http\Controllers\Front;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Studiobarg\Category\Domain\Entities\Category;
use Studiobarg\Category\Infrastructure\EloquentCategory;
use Studiobarg\Service\Domain\Interfaces\ServiceRepositoryInterface;

class CategoryController extends Controller
{
    public function __construct(
        private readonly ServiceRepositoryInterface $serviceRepository
    ) {}

    /**
     * Show list of services in a category.
     */
    public function show(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 12);
        $categories = $this->getCategories();
        $services = $this->serviceRepository->search(
            query: null,
            perPage: $perPage
        );

        return view('service::frontend.list', compact('services', 'categories'));
    }
    private function getCategories()
    {
        if (class_exists(\Studiobarg\Category\Infrastructure\EloquentCategory::class)) {
            return \Studiobarg\Category\Infrastructure\EloquentCategory::query()
                ->where('type', 'service')
                ->where('is_active', true)
                ->get();
        }

        return collect([]);
    }
}
