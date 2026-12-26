@php
    $adminLayout = config('category.admin_layout') ?: 'Category::layouts.standalone';
@endphp
@extends($adminLayout)

@section('title', __('category::category.create_title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">{{ __('category::category.create_title') }}</h4>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    @include('Category::admin.category._form', [
                        'category' => null,
                        'parentCategories' => $parentCategories,
                        'context' => $context,
                        'seoData' => $seoData ?? [],
                        'slugPortAvailable' => $slugPortAvailable ?? false,
                        'seoPortAvailable' => $seoPortAvailable ?? false,
                        'action' => route(config('category.route_name_prefix', 'admin.category.') . 'store'),
                        'method' => 'POST',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
