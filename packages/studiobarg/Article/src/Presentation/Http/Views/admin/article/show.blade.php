@extends('Dashboard::master')

@section('title', $articleDetail->article->title ?? 'مقاله')

@section('content')
    @include('article::admin.article.partials.recovery-confirmation')
    @include('article::shared.partials.flash-messages')

    <div class="row">
        {{-- محتوای اصلی --}}
        <div class="col-lg-8">
            <div class="pd-20 card-box mb-30" style="border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); border: none;">
                <div class="clearfix mb-20">
                    <div class="pull-left">
                        <h4 class="text-blue h4 mb-2" style="font-weight: 600;">{{ $articleDetail->article->title }}</h4>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @include('article::shared.partials.status-badge', ['status' => $articleDetail->article->status])
                            <span class="text-muted small">
                                <i class="icon-copy dw dw-eye mr-1"></i>{{ $articleDetail->article->views ?? 0 }} بازدید
                            </span>
                            <span class="text-muted small">
                                <i class="icon-copy dw dw-time mr-1"></i>{{ $articleDetail->article->readingTime ?? 0 }} دقیقه مطالعه
                            </span>
                        </div>
                    </div>
                    <div class="pull-right">
                        <a class="btn btn-primary btn-sm" href="{{ route('admin.articles.workflow.show', $articleDetail->article->id) }}">گردش کار و نسخه‌ها</a>
                        @if($articleDetail->eloquentModel && auth()->user()->can('editContent', $articleDetail->eloquentModel) && in_array($articleDetail->eloquentModel->status, ['draft', 'rejected', 'published'], true))
                        <a href="{{ route('admin.articles.edit', $articleDetail->article->id) }}" class="btn btn-warning btn-sm">
                            <i class="icon-copy dw dw-edit"></i> ویرایش
                        </a>
                        @endif
                        <a href="{{ route('admin.articles.index') }}" class="btn btn-secondary btn-sm">
                            <i class="icon-copy dw dw-back"></i> بازگشت
                        </a>
                    </div>
                </div>

                <div class="article-detail-list" style="border-radius: 10px; overflow: hidden;">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr class="border-bottom">
                                <th width="180" class="text-muted font-weight-600 py-3">عنوان</th>
                                <td class="py-3">{{ $articleDetail->article->title }}</td>
                            </tr>
                            <tr class="border-bottom">
                                <th class="text-muted font-weight-600 py-3">نامک</th>
                                <td class="py-3"><code class="bg-light px-2 py-1 rounded">{{ $articleDetail->article->slug }}</code></td>
                            </tr>
                            <tr class="border-bottom">
                                <th class="text-muted font-weight-600 py-3">خلاصه</th>
                                <td class="py-3">{{ $articleDetail->article->excerpt ?: '—' }}</td>
                            </tr>
                            <tr class="border-bottom">
                                <th class="text-muted font-weight-600 py-3 align-top pt-3">محتوا</th>
                                <td class="py-3 pt-3 article-body-content">{!! app(\Studiobarg\Article\Application\Services\ArticleContentRenderer::class)->render($articleDetail->article->body, $articleDetail->article->bodyDelta) !!}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- سایدبار راست --}}
        <div class="col-lg-4">
            <div class="card-box mb-30" style="border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); border: none;">
                {{-- تصویر شاخص --}}
                <div class="pd-20 border-bottom">
                    <h5 class="weight-600 mb-15 d-flex align-items-center">
                        <span class="bg-primary text-white rounded-circle p-2 mr-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px;">
                            <i class="icon-copy dw dw-picture"></i>
                        </span>
                        تصویر شاخص مقاله
                    </h5>
                    @php
                        $imgPath = null;
                        if ($articleDetail->eloquentModel) {
                            $imgPath = $articleDetail->eloquentModel->getFirstMediaUrl('thumbnail', 'preview')
                                ?: $articleDetail->eloquentModel->getFirstMediaUrl('thumbnail')
                                ?: ($articleDetail->eloquentModel->featured_image_url ?? null);
                        }
                        $imgPath = $imgPath ?: ($articleDetail->article->featured_image_url ?? null);
                    @endphp
                    @if($imgPath)
                    <div class="rounded overflow-hidden" style="border: 1px solid #e8ecf1; box-shadow: 0 2px 12px rgba(0,0,0,0.06);">
                        <img src="{{ $imgPath }}" alt="{{ $articleDetail->article->title }}" class="w-100" style="max-height: 280px; object-fit: cover; display: block;">
                    </div>
                    @else
                        <div class="text-center py-5 rounded" style="background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%); border: 2px dashed #c3cfe2;">
                            <i class="icon-copy dw dw-picture" style="font-size: 48px; color: #c3cfe2;"></i>
                            <p class="text-muted mb-0 mt-2 small">تصویری انتخاب نشده</p>
                        </div>
                    @endif
                </div>

                {{-- دسته‌بندی انتخاب شده --}}
                <div class="pd-20">
                    <h5 class="weight-600 mb-15 d-flex align-items-center">
                        <span class="bg-success text-white rounded-circle p-2 mr-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px;">
                            <i class="icon-copy dw dw-folder"></i>
                        </span>
                        دسته‌بندی
                    </h5>
                    @php
                        $selectedCategory = $categories->firstWhere('id', $articleDetail->article->categoryId);
                    @endphp
                    @if($selectedCategory)
                        <a href="{{ route('admin.articles.index', ['category_ids' => [$selectedCategory->id]]) }}" class="d-inline-flex align-items-center px-3 py-2 rounded text-decoration-none" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(102,126,234,0.4)';" onmouseout="this.style.transform=''; this.style.boxShadow='';">
                            <i class="icon-copy dw dw-tag mr-2"></i>
                            {{ $selectedCategory->title }}
                        </a>
                    @else
                        <div class="py-2 px-3 rounded d-inline-block" style="background: #f5f7fa; color: #6c757d;">
                            <i class="icon-copy dw dw-folder-open mr-1"></i>
                            بدون دسته‌بندی
                        </div>
                    @endif
                </div>

                {{-- خلاصه وضعیت --}}
                <div class="pd-20 pt-0">
                    <h5 class="weight-600 mb-15 d-flex align-items-center">
                        <span class="bg-info text-white rounded-circle p-2 mr-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px;">
                            <i class="icon-copy dw dw-document"></i>
                        </span>
                        خلاصه
                    </h5>
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex justify-content-between py-2 border-bottom border-light">
                            <span class="text-muted">وضعیت</span>
                            @include('article::shared.partials.status-badge', ['status' => $articleDetail->article->status])
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom border-light">
                            <span class="text-muted">بازدید</span>
                            <span class="weight-600">{{ number_format($articleDetail->article->views ?? 0) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span class="text-muted">زمان مطالعه</span>
                            <span class="weight-600">{{ $articleDetail->article->readingTime ?? 0 }} دقیقه</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    @vite(['resources/css/editorjs-article.css'])
    <style>
        .article-body-content { line-height: 1.8; }
        .article-body-content img { max-width: 100%; height: auto; border-radius: 8px; }
        .article-body-content p { margin-bottom: 1rem; }
        @media (max-width: 991px) {
            .pull-left, .pull-right { float: none !important; }
            .pull-right { margin-top: 1rem; }
        }
    </style>
@endsection
