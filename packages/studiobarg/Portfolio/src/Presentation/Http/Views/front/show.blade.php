@extends(config('portfolio.presentation.front_layout', 'portfolio::layouts.standalone'))

@section('creovibe-home', '1')

@php
    $locale = app()->getLocale();
    $listLabel = $locale === 'fa' ? 'نمونه‌کارها' : 'Portfolio';
    $trans = $portfolio->translation($locale);
    $title = $trans?->title ?? $portfolio->title;
    $description = $trans?->description ?? $portfolio->description;
    $hero = $portfolio->featured_image_webp_url ?: $portfolio->featured_image_url;
@endphp

@section('title', $trans?->meta_title ?: $title)
@section('description', $trans?->meta_description ?: Str::limit(strip_tags($description ?? ''), 155))
@push('head')
    @if($hero)<link rel="preload" as="image" href="{{ $hero }}" fetchpriority="high">@endif
@endpush

@section('content')
    @include('FrontPortfolio::partials.page-title', ['heading' => $title, 'detail' => true])
    <section class="project-details pt-120 pb-70">
        <div class="container">
            @include('FrontPortfolio::partials.details')
            <div class="project-details__content">
                @if($description)
                    <div class="text mb-5">{!! $description !!}</div>
                @endif
                @include('FrontPortfolio::partials.sections')
            </div>
        </div>
    </section>
    @if(!empty($relatedArticleLinks))
        <div class="container pb-5">
            @include('Common::partials.related-content', [
                'links' => $relatedArticleLinks,
                'heading' => $locale === 'fa' ? 'مقالات مرتبط با این نمونه‌کار' : 'Related articles',
                'headingId' => 'portfolio-related-articles',
            ])
        </div>
    @endif
    @if(!empty($relatedPortfolios))
        <section class="projects-section-two">
            <div class="container">
                <div class="sec-title"><h2 class="h3 title">{{ $locale === 'fa' ? 'نمونه‌کارهای مرتبط' : 'Related projects' }}</h2></div>
                <div class="row">
                    @foreach($relatedPortfolios as $related)
                        @include('FrontPortfolio::partials.card', ['item' => $related, 'index' => $loop->index])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
