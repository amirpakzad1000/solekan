@extends('Dashboard::master')
@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard') }}">پیشخوان</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.pages.index') }}">مدیریت صفحات</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            جزئیات صفحه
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
            <div class="pull-right">
                <a href="{{ route('admin.pages.edit', $pageModel->id) }}" class="btn btn-warning">
                    <i class="fa fa-edit"></i> ویرایش
                </a>
                <a href="{{ route('pages.show', ['locale' => app()->getLocale(), 'slug' => $pageModel->slug]) }}"
                   class="btn btn-info"
                   target="_blank">
                    <i class="fa fa-eye"></i> مشاهده در سایت
                </a>
                <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-right"></i> بازگشت
                </a>
            </div>
            <h4 class="text-blue h4">جزئیات صفحه</h4>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">{{ $pageModel->title }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>نامک (URL):</strong>
                            <code>{{ $pageModel->slug }}</code>
                        </div>

                        <div class="mb-3">
                            <strong>آدرس کامل:</strong>
                            <a href="{{ route('pages.show', ['locale' => app()->getLocale(), 'slug' => $pageModel->slug]) }}" target="_blank">
                                {{ route('pages.show', ['locale' => app()->getLocale(), 'slug' => $pageModel->slug]) }}
                            </a>
                        </div>

                        <div class="mb-3">
                            <strong>تاریخ ایجاد:</strong>
                            {{ $pageModel->created_at->format('Y/m/d H:i') }}
                        </div>

                        <div class="mb-3">
                            <strong>آخرین بروزرسانی:</strong>
                            {{ $pageModel->updated_at->format('Y/m/d H:i') }}
                        </div>

                        @if($pageModel->content)
                            <div class="mb-3">
                                <strong>محتوای صفحه:</strong>
                                <div class="border p-3 mt-2" style="max-height: 300px; overflow-y: auto;">
                                    {!! $pageModel->content !!}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">اطلاعات SEO</h5>
                    </div>
                    <div class="card-body">
                        @if($pageModel->seoMeta)
                            <div class="mb-3">
                                <strong>عنوان متا:</strong>
                                <p class="text-muted">{{ $pageModel->seoMeta->meta_title ?: 'تعریف نشده' }}</p>
                            </div>

                            <div class="mb-3">
                                <strong>توضیحات متا:</strong>
                                <p class="text-muted">{{ $pageModel->seoMeta->meta_description ?: 'تعریف نشده' }}</p>
                            </div>

                            <div class="mb-3">
                                <strong>کلمات کلیدی:</strong>
                                <p class="text-muted">{{ is_array($pageModel->seoMeta->meta_keywords) ? implode(', ', $pageModel->seoMeta->meta_keywords) : ($pageModel->seoMeta->meta_keywords ?: 'تعریف نشده') }}</p>
                            </div>

                            @if($pageModel->seoMeta->canonical)
                                <div class="mb-3">
                                    <strong>آدرس کانونیکال:</strong>
                                    <p class="text-muted">{{ $pageModel->seoMeta->canonical }}</p>
                                </div>
                            @endif
                        @else
                            <p class="text-muted">اطلاعات SEO تعریف نشده است.</p>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="card-title">عملیات</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.pages.edit', $pageModel->id) }}" class="btn btn-warning">
                                <i class="fa fa-edit"></i> ویرایش صفحه
                            </a>
                            <a href="{{ route('pages.show', ['locale' => app()->getLocale(), 'slug' => $pageModel->slug]) }}"
                               class="btn btn-info"
                               target="_blank">
                                <i class="fa fa-eye"></i> مشاهده در سایت
                            </a>
                            <form action="{{ route('admin.pages.destroy', $pageModel->id) }}"
                                  method="POST"
                                  onsubmit="return confirm('آیا مطمئن هستید که می‌خواهید این صفحه را حذف کنید؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="fa fa-trash"></i> حذف صفحه
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


