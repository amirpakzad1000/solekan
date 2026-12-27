@extends(config('service.presentation.admin_layout', 'service::layouts.standalone'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ (Route::has(config('service.presentation.dashboard_route', 'admin.dashboard')) ? route(config('service.presentation.dashboard_route', 'admin.dashboard')) : url('/')) }}">پیشخوان</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.services.index') }}">سرویس‌ها</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            {{ $service->title }}
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">{{ $service->title }}</h4>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-warning">
                    <i class="fa fa-edit"></i> ویرایش
                </a>
                <a href="{{ route('admin.services.index') }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> بازگشت
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>اطلاعات سرویس</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <tr>
                                <th width="30%">عنوان:</th>
                                <td>{{ $service->title }}</td>
                            </tr>
                            <tr>
                                <th>اسلاگ:</th>
                                <td>{{ $service->slug }}</td>
                            </tr>
                            <tr>
                                <th>دسته‌بندی:</th>
                                <td>{{ $service->category?->title ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>قیمت:</th>
                                <td>{{ number_format($service->price, 0) }} تومان</td>
                            </tr>
                            <tr>
                                <th>وضعیت:</th>
                                <td>
                                    @if($service->status)
                                        <span class="badge badge-success">منتشر</span>
                                    @else
                                        <span class="badge badge-secondary">پیش‌نویس</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>وضعیت تایید:</th>
                                <td>
                                    <span class="badge badge-info">{{ $service->confirmation_status }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>تاریخ ایجاد:</th>
                                <td>{{ $service->created_at->format('Y/m/d H:i') }}</td>
                            </tr>
                            <tr>
                                <th>آخرین بروزرسانی:</th>
                                <td>{{ $service->updated_at->format('Y/m/d H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5>خلاصه توضیحات</h5>
                    </div>
                    <div class="card-body">
                        <p>{{ $service->short_description }}</p>
                    </div>
                </div>

                @if($service->description)
                <div class="card mt-3">
                    <div class="card-header">
                        <h5>توضیحات کامل</h5>
                    </div>
                    <div class="card-body">
                        <div class="service-description service-description-content">
                            {!! app(\Studiobarg\Service\Application\Services\ServiceContentRenderer::class)->render($service->description, app()->getLocale()) !!}
                        </div>
                    </div>
                </div>
                @endif

                @if($service->seo_title || $service->seo_description)
                <div class="card mt-3">
                    <div class="card-header">
                        <h5>اطلاعات سئو</h5>
                    </div>
                    <div class="card-body">
                        @if($service->seo_title)
                            <p><strong>عنوان سئو:</strong> {{ $service->seo_title }}</p>
                        @endif
                        @if($service->seo_description)
                            <p><strong>توضیحات سئو:</strong> {{ $service->seo_description }}</p>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>تصویر شاخص</h5>
                    </div>
                    <div class="card-body text-center">
                        @if($service->featured_image_url)
                            <img src="{{ $service->featured_image_url }}" alt="{{ $service->title }}" class="img-fluid rounded" style="max-height: 200px;">
                        @else
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                <i class="fa fa-image text-muted fa-3x"></i>
                            </div>
                        @endif
                    </div>
                </div>

                @if($service->gallery_images->count() > 0)
                <div class="card mt-3">
                    <div class="card-header">
                        <h5>گالری ({{ $service->gallery_images->count() }} تصویر)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($service->gallery_images->take(6) as $media)
                                <div class="col-6 mb-2">
                                    <img src="{{ $media->getUrl('thumb') }}" alt="{{ $media->name }}" class="img-fluid rounded">
                                </div>
                            @endforeach
                        </div>
                        @if($service->gallery_images->count() > 6)
                            <p class="text-muted text-center mt-2">
                                و {{ $service->gallery_images->count() - 6 }} تصویر دیگر...
                            </p>
                        @endif
                        <div class="text-center mt-3">
                            <a href="{{ route('admin.services.media.index', $service) }}" class="btn btn-info btn-sm">
                                <i class="fa fa-images"></i> مدیریت گالری
                            </a>
                        </div>
                    </div>
                </div>
                @endif

                <div class="card mt-3">
                    <div class="card-header">
                        <h5>عملیات</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-warning">
                                <i class="fa fa-edit"></i> ویرایش سرویس
                            </a>
                            <a href="{{ route('admin.services.media.index', $service) }}" class="btn btn-info">
                                <i class="fa fa-images"></i> مدیریت رسانه
                            </a>
                            @if($service->category && $service->category->slug && $service->slug)
                                <a href="{{ route('services.category.service.show', [
                                    'locale'   => app()->getLocale(),
                                    'category' => $service->category->slug,
                                    'service'  => $service->slug]) }}"
                                    class="btn btn-success" target="_blank">
                                    <i class="fa fa-eye"></i> مشاهده در سایت
                                </a>
                            @endif
                            <form action="{{ route('admin.services.destroy', $service) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger w-100" onclick="return confirm('آیا مطمئن هستید که می‌خواهید این سرویس را حذف کنید؟')">
                                    <i class="fa fa-trash"></i> حذف سرویس
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<link href="{{ asset('front/custom.css') }}" rel="stylesheet">
@if(config('service.presentation.host_assets', false))
    @vite(['resources/css/editorjs-article.css'])
@endif
@endpush
