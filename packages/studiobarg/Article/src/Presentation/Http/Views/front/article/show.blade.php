@extends('Front::layout.master')

@php
    $heroPath = $articleVm->heroImagePath;
    if ($heroPath === 'front/img/all-images/blog-img15.png' && !is_file(public_path($heroPath))) {
        $heroPath = null;
    }
    $heroUrl = $heroPath ? (str_starts_with($heroPath, '/') ? $heroPath : asset($heroPath)) : null;
@endphp

@push('head')
    @if($heroUrl)
        <link rel="preload" as="image" href="{{ $heroUrl }}" fetchpriority="high">
    @endif
@endpush

@section('content')
    @include('article::front.article.partials.page-title', [
        'heading' => __('article::messages.show.details_title'),
        'currentCrumb' => \Illuminate\Support\Str::limit($articleVm->title, 60),
        'detailHero' => true,
    ])
    @include('article::front.article.partials.styles')

    @vite(['resources/css/editorjs-article.css'])

    @php
        $locale = app()->getLocale();
        $publishedLabel = $locale === 'fa' ? $articleVm->publishedAtJalali : $articleVm->publishedAtLabel;
        $dateParts = explode($locale === 'fa' ? '/' : ' ', $publishedLabel);
        $dayLabel = $locale === 'fa' ? ($dateParts[2] ?? '') : ($dateParts[0] ?? '');
        $monthLabel = $locale === 'fa'
            ? (count($dateParts) === 3 ? $dateParts[0].'/'.$dateParts[1] : '')
            : implode(' ', array_slice($dateParts, 1));
        $commentCount = isset($ratingSummary) ? (int) ($ratingSummary['comment_count'] ?? 0) : null;
        $shareUrl = $canonicalUrl;
    @endphp

    <progress class="article-reading-progress" id="article-reading-progress" max="100" value="0"
              aria-label="{{ __('article::messages.show.reading_progress') }}" hidden></progress>
    <section class="blog-details article-detail-view pt-120 pb-120">
        <div class="container">
            <div class="row">
                <div class="col-xl-8 col-lg-7">
                    <article class="blog-details__left">
                        @if($heroUrl)
                            <div class="blog-details__img">
                                <img src="{{ $heroUrl }}" alt="{{ $articleVm->title }}" loading="eager" fetchpriority="high" decoding="async">
                                @if($publishedLabel)
                                    <time class="blog-details__date" datetime="{{ $articleVm->publishedAtIso }}" aria-label="{{ $publishedLabel }}">
                                        <span class="day">{{ $dayLabel }}</span>
                                        <span class="month">{{ $monthLabel }}</span>
                                    </time>
                                @endif
                            </div>
                        @endif
                        <div class="blog-details__content">
                            <ul class="list-unstyled blog-details__meta article-detail-meta">
                                @if($articleVm->authorName)
                                    <li>
                                        @if($articleVm->authorId && \Illuminate\Support\Facades\Route::has('articles.author'))
                                            <a href="{{ route('articles.author', ['locale' => $locale, 'author_id' => $articleVm->authorId]) }}"><i class="fas fa-user-circle"></i> {{ $articleVm->authorName }}</a>
                                        @else
                                            <span><i class="fas fa-user-circle"></i> {{ $articleVm->authorName }}</span>
                                        @endif
                                    </li>
                                @endif
                                @if($commentCount !== null)
                                    <li><a href="#article-comments"><i class="fas fa-comments"></i> {{ $commentCount }} {{ __('article::messages.show.comments_label') }}</a></li>
                                @endif
                                @if($articleVm->categoryName)
                                    <li>
                                        @if($articleVm->categoryRouteParam)
                                            <a href="{{ route('articles.category', ['locale' => $locale, 'category' => $articleVm->categoryRouteParam]) }}"><i class="far fa-folder"></i> {{ $articleVm->categoryName }}</a>
                                        @else
                                            <span><i class="far fa-folder"></i> {{ $articleVm->categoryName }}</span>
                                        @endif
                                    </li>
                                @endif
                                @if($publishedLabel)
                                    <li>
                                        @if($articleVm->publishedAtYear && $articleVm->publishedAtMonth)
                                            <a href="{{ route('articles.archive', ['locale' => $locale, 'year' => $articleVm->publishedAtYear, 'month' => $articleVm->publishedAtMonth]) }}"><time datetime="{{ $articleVm->publishedAtIso }}"><i class="far fa-calendar-alt"></i> {{ $publishedLabel }}</time></a>
                                        @else
                                            <time datetime="{{ $articleVm->publishedAtIso }}"><i class="far fa-calendar-alt"></i> {{ $publishedLabel }}</time>
                                        @endif
                                    </li>
                                @endif
                                <li><span><i class="far fa-clock"></i> {{ $articleVm->readingTime }} {{ __('article::messages.show.min_read') }}</span></li>
                                <li><span><i class="far fa-eye"></i> {{ number_format($articleVm->views) }} {{ __('article::messages.show.views') }}</span></li>
                            </ul>
                            <h1 class="h3 blog-details__title">{{ $articleVm->title }}</h1>
                            @if($contentUpdatedAt)
                                <p class="article-updated-date">
                                    {{ __('article::messages.show.last_updated') }}:
                                    <time datetime="{{ $contentUpdatedAt->toAtomString() }}">{{ $locale === 'fa' ? \Morilog\Jalali\Jalalian::forge($contentUpdatedAt)->format('Y/m/d') : $contentUpdatedAt->format('d M Y') }}</time>
                                </p>
                            @endif
                            @include('article::front.article.partials.toc')
                            {{-- ArticleContentRenderer supplies sanitized HTML; the TOC only adds anchors. --}}
                            <div class="article-body-content" id="article-body">
                                {!! $readingContent->html !!}
                            </div>
                        </div>

                        @if(!empty($tagsData) || $shareUrl)
                            <div class="blog-details__bottom">
                                @if(!empty($tagsData))
                                    <p class="blog-details__tags">
                                        <span>{{ __('article::messages.show.tags') }}</span>
                                        @foreach($tagsData as $tItem)
                                            <a href="{{ route('articles.tag.show', ['locale' => $locale, 'tag' => $tItem['slug']]) }}">{{ $tItem['name'] }}</a>
                                        @endforeach
                                    </p>
                                @endif
                                @if($shareUrl)
                                    <div class="blog-details__social-list" aria-label="{{ __('article::messages.show.social') }}">
                                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                                        <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&amp;text={{ urlencode($articleVm->title) }}" target="_blank" rel="noopener noreferrer" aria-label="X / Twitter"><i class="fab fa-twitter"></i></a>
                                        <a href="https://www.linkedin.com/shareArticle?mini=true&amp;url={{ urlencode($shareUrl) }}&amp;title={{ urlencode($articleVm->title) }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if(!empty($articleDetail->faqs))
                            <section class="article-faqs mt-5">
                                <h2 class="h3 mb-4">{{ __('article::messages.show.faqs') }}</h2>
                                @foreach($articleDetail->faqs as $faq)
                                    <details class="article-faq mb-3">
                                        <summary>{{ $faq->question ?? '' }}</summary>
                                        <p>{{ $faq->answer ?? '' }}</p>
                                    </details>
                                @endforeach
                            </section>
                        @endif
                        @include('article::front.article.partials.author-profile')
                        @include('article::front.article.partials.navigation')
                    </article>

                    @include('article::front.article.partials.comments')
                </div>
                <div class="col-xl-4 col-lg-5">
                    @include('article::front.article.partials.sidebar')
                </div>
            </div>
        </div>
    </section>

    @if(!empty($relatedContent['services']) || !empty($relatedContent['portfolios']))
        <div class="container pb-90">
            @include('Common::partials.related-content', [
                'links' => $relatedContent['services'] ?? [],
                'heading' => $locale === 'fa' ? 'خدمات مرتبط با این مقاله' : 'Related services',
                'headingId' => 'article-related-services',
            ])
            @include('Common::partials.related-content', [
                'links' => $relatedContent['portfolios'] ?? [],
                'heading' => $locale === 'fa' ? 'نمونه‌کارهای مرتبط' : 'Related projects',
                'headingId' => 'article-related-portfolios',
            ])
        </div>
    @endif

    @if(!empty($relatedArticles))
        <section class="blog-section denge-fade pt-0 pb-90">
            <div class="container">
                <div class="sec-title">
                    <h2 class="title">{{ __('article::messages.show.related_articles') }}</h2>
                </div>
                <div class="row g-24">
                    @foreach($relatedArticles as $relatedArticle)
                        @include('article::front.article.partials.card', ['article' => $relatedArticle, 'showExcerpt' => false])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('front/assets/js/article-reading.js') }}" defer></script>
@endpush
