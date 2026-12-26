@php
    $adminLayout = config('category.admin_layout') ?: 'Category::layouts.standalone';
@endphp
@extends($adminLayout)

@section('title', __('category::category.title'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">{{ __('category::category.list_title') }}</h4>
                    <div class="d-flex gap-2">
                        <div class="btn-group flex-row-reverse ml-2" role="group">
                            @foreach($categoryTypes as $typeValue => $typeLabel)
                                <a href="{{ route(config('category.route_name_prefix', 'admin.category.') . 'index', ['context' => $typeValue]) }}"
                                   class="btn btn-sm {{ $context === $typeValue ? 'btn-primary' : 'btn-outline-primary' }}">
                                    {{ $typeLabel }}
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route(config('category.route_name_prefix', 'admin.category.') . 'create', ['context' => $context]) }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> {{ __('category::category.create_button') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(count($categories) > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('category::category.name') }}</th>
                                        <th>{{ __('category::category.slug') }}</th>
                                        <th>{{ __('category::category.parent') }}</th>
                                        <th>{{ __('category::category.status') }}</th>
                                        <th>{{ __('category::category.children_count') }}</th>
                                        <th>{{ __('category::category.related_items_count') }}</th>
                                        <th>{{ __('category::category.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($categories as $category)
                                        @include('Category::admin.category._category_row', ['category' => $category, 'depth' => 0])
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> {{ __('category::category.empty') }}
                            <a href="{{ route(config('category.route_name_prefix', 'admin.category.') . 'create', ['context' => $context]) }}" class="alert-link">{{ __('category::category.create_button') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
