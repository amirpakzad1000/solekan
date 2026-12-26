@extends('Front::layout.master')

@php
    $locale = app()->getLocale();
    $tagName = method_exists($tag, 'getTitleForLocale') ? $tag->getTitleForLocale($locale) : ($tag->name ?? '');
    $tagSlug = method_exists($tag, 'getSlugForLocale') ? $tag->getSlugForLocale($locale) : ($tag->slug ?? '');
@endphp

@section('title', $metaTitle ?? __('article::front.articles_with_tag', ['tag' => $tagName]) . ' | ' . config('app.name'))
@section('description', $metaDescription ?? __('article::front.articles_with_tag', ['tag' => $tagName]))

@section('content')
    <!--<< Breadcrumb Section Start >>-->
    <div class="breadcrumb-wrapper section-padding bg-cover" style="background-image: url('{{ asset('front/assets/img/breadcrumb.jpg') }}');">
        <div class="container">
            <div class="page-heading">
                <h1 class="wow fadeInUp" data-wow-delay=".3s">{{ __('article::front.articles_with_tag', ['tag' => $tagName]) }}</h1>
                <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                    <li>
                        <a href="{{ route('front.home', ['locale' => app()->getLocale()]) }}">
                            @lang('article::front.home')
                        </a>
                    </li>
                    <li>
                        <i class="fas fa-chevron-left"></i>
                    </li>
                    <li>
                        <a href="{{ route('articles.index', ['locale' => app()->getLocale()]) }}">
                            @lang('article::front.articles')
                        </a>
                    </li>
                    <li>
                        <i class="fas fa-chevron-left"></i>
                    </li>
                    <li class="style-2">
                        {{ $tagName }}
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <!--<< Breadcrumb Section End >>-->

    <!--<< Blog Wrapper Here >>-->
    <section class="blog-wrapper news-wrapper section-padding" id="blog">
        <div class="container">
            <div class="row">
                @forelse($articles as $article)
                    <div class="col-xl-4 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay=".3s">
                        <div class="news-card-items">
                            @php
                                $articleUrl = is_object($article) && method_exists($article, 'url') ? $article->url() : ($article->url ?? null);
                                $thumbUrl = is_object($article) && isset($article->thumbnailUrl) ? $article->thumbnailUrl : (isset($article->cardImagePath) ? asset($article->cardImagePath) : asset('front/img/placeholder/article-placeholder.jpg'));
                                $title = $article->title ?? '';
                                $pubDate = $article->publishedAtFormatted ?? ($locale === 'fa' ? ($article->publishedAtJalali ?? '') : ($article->publishedAtLabel ?? ''));
                                $categoryName = $article->categoryName ?? null;
                                $categoryUrl = $article->categoryUrl ?? (!empty($article->categoryRouteParam) ? route('articles.category', ['locale' => $locale, 'category' => $article->categoryRouteParam]) : null);
                                $authorName = $article->authorName ?? null;
                                $readingTime = $article->readingTime ?? 0;
                            @endphp

                            @if($articleUrl)
                                <a href="{{ $articleUrl }}" class="d-block">
                                    <div class="news-image bg-cover" style="background-image: url('{{ $thumbUrl }}');"></div>
                                </a>
                            @else
                                <div class="news-image bg-cover" style="background-image: url('{{ $thumbUrl }}');"></div>
                            @endif

                            <div class="news-content">
                                <div class="news-meta">
                                    <span class="news-date">{{ $pubDate }}</span>
                                    @if(!empty($categoryName))
                                        <span class="news-category">
                                            @if(!empty($categoryUrl))
                                                <a href="{{ $categoryUrl }}">{{ $categoryName }}</a>
                                            @else
                                                {{ $categoryName }}
                                            @endif
                                        </span>
                                    @endif
                                    @if(!empty($authorName))
                                        <span class="news-author"><i class="far fa-user"></i> {{ $authorName }}</span>
                                    @endif
                                    <span class="news-reading-time"><i class="far fa-clock"></i> {{ $readingTime }} {{ __('article::messages.show.min_read') }}</span>
                                </div>
                                <h4>
                                    @if($articleUrl)
                                        <a href="{{ $articleUrl }}">{{ Str::limit($title, 60) }}</a>
                                    @else
                                        <span>{{ Str::limit($title, 60) }}</span>
                                    @endif
                                </h4>
                                @if($articleUrl)
                                    <a class="link-btn" href="{{ $articleUrl }}">{{ __('article::front.read_more') }}<i class="far fa-arrow-left"></i></a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5">
                        <div class="space40"></div>
                        <i class="fas fa-tag fa-3x text-muted mb-3"></i>
                        <h3 class="mb-3 mt-3">@lang('article::front.no_articles_for_tag')</h3>
                        <a href="{{ route('articles.index', ['locale' => app()->getLocale()]) }}" class="theme-btn mt-3">
                            @lang('article::front.back_to_articles') <i class="far fa-arrow-left"></i>
                        </a>
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($articles->hasPages())
                <div class="page-nav-wrap mt-5 text-center">
                    {{ $articles->onEachSide(1)->links('vendor.pagination.bootstrap-4') }}
                </div>
            @endif
        </div>
    </section>
    <!--<< Blog Wrapper End >>-->
@endsection
