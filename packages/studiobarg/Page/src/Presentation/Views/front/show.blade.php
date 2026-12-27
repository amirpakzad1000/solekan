@extends('Front::layout.master')

@section('title', $metaTitle ?? $pageVm->seoTitle ?? $pageVm->title)
@section('description', $pageVm->seoDescription ?: \Illuminate\Support\Str::limit(strip_tags($pageVm->bodyHtml ?? $pageVm->title ?? ''), 160) ?: $metaDescription ?: ($globalMetaDescription ?? '') ?: $pageVm->title ?: config('app.name', 'Real Estate Platform'))

@section('content')
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <article class="page-content">
                    <header class="page-header mb-4">
                        @if($pageVm->heroImageUrl)
                            <div class="page-hero mb-4">
                                <img src="{{ $pageVm->heroImageUrl }}" alt="{{ e($pageVm->title) }}" class="img-fluid rounded">
                            </div>
                        @endif
                        <h1 class="page-title">{{ $pageVm->title }}</h1>
                        @if($pageVm->updatedAt)
                            <div class="page-meta text-muted">
                                <time datetime="{{ $pageVm->updatedAt->format('c') }}">
                                    {{ $pageVm->updatedAt->format('d F Y') }}
                                </time>
                            </div>
                        @endif
                    </header>

                    <div class="page-body">
                        @if($pageVm->bodyHtml)
                            <div class="content">
                                {!! $pageVm->bodyHtml !!}
                            </div>
                        @else
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i>
                                {{ __('page::messages.show.content_empty') }}
                            </div>
                        @endif
                    </div>

                    @if(!empty($pageVm->galleryImageUrls))
                        <div class="page-gallery mt-4">
                            <div class="row g-3">
                                @foreach($pageVm->galleryImageUrls as $url)
                                    <div class="col-6 col-md-4">
                                        <img src="{{ $url }}" alt="" class="img-fluid rounded">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </article>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .page-content {
        padding: 2rem 0;
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 1rem;
        line-height: 1.2;
    }

    .page-meta {
        font-size: 0.9rem;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #eee;
    }

    .page-body .content {
        font-size: 1.1rem;
        line-height: 1.8;
        color: #555;
    }

    .page-body .content h1,
    .page-body .content h2,
    .page-body .content h3,
    .page-body .content h4,
    .page-body .content h5,
    .page-body .content h6 {
        margin-top: 2rem;
        margin-bottom: 1rem;
        font-weight: 600;
        color: #333;
    }

    .page-body .content p {
        margin-bottom: 1.5rem;
    }

    .page-body .content ul,
    .page-body .content ol {
        margin-bottom: 1.5rem;
        padding-right: 2rem;
    }

    .page-body .content blockquote {
        border-right: 4px solid #007bff;
        padding-right: 1rem;
        margin: 2rem 0;
        font-style: italic;
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 0 4px 4px 0;
    }

    .page-body .content img {
        max-width: 100%;
        height: auto;
        border-radius: 4px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin: 1rem 0;
    }

    .page-body .content table {
        width: 100%;
        border-collapse: collapse;
        margin: 1.5rem 0;
    }

    .page-body .content table th,
    .page-body .content table td {
        padding: 0.75rem;
        text-align: right;
        border: 1px solid #ddd;
    }

    .page-body .content table th {
        background-color: #f8f9fa;
        font-weight: 600;
    }

    @media (max-width: 768px) {
        .page-title {
            font-size: 2rem;
        }

        .page-content {
            padding: 1rem 0;
        }
    }
</style>
@endpush
