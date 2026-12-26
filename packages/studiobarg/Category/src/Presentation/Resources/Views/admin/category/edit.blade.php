@php
    $adminLayout = config('category.admin_layout') ?: 'Category::layouts.standalone';
    $defaultLocale = (string) config('category.default_locale', 'fa');
    $displayTitle = $categoryData['name'][$defaultLocale]
        ?? (is_array($categoryData['name'] ?? null) ? reset($categoryData['name']) : '')
        ?? '';
@endphp
@extends($adminLayout)

@section('title', __('category::category.edit_title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">{{ __('category::category.edit_title') }}: {{ $displayTitle }}</h4>
                </div>
                <div class="card-body">
                    @include('Category::admin.category._form', [
                        'category' => (object) $categoryData,
                        'parentCategories' => $parentCategories,
                        'context' => $contextString,
                        'seoData' => $seoData ?? [],
                        'slugPortAvailable' => $slugPortAvailable ?? false,
                        'seoPortAvailable' => $seoPortAvailable ?? false,
                        'action' => route(config('category.route_name_prefix', 'admin.category.') . 'update', $categoryData['id']),
                        'method' => 'PUT',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
