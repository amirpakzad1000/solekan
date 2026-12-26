{{-- FrontArticleViewModel; Creovibe uses two images for its hover effect. --}}
@php
    $cardUrl = $article->url();
    $cardImage = $article->cardImagePath;
    if ($cardImage === 'front/img/placeholder/article-placeholder.jpg' && !is_file(public_path($cardImage))) {
        $cardImage = null;
    }
    $cardImage = $cardImage ? (str_starts_with($cardImage, '/') ? $cardImage : asset($cardImage)) : null;
    $cardDate = app()->getLocale() === 'fa' ? $article->publishedAtJalali : $article->publishedAtLabel;
@endphp
<div class="col-xxl-4 col-lg-6">
    <article class="blog-block denge-fade article-grid-card">
        <div class="inner-block">
            <div class="image">
                @if($cardUrl)
                    <a href="{{ $cardUrl }}" tabindex="-1" aria-hidden="true">
                @endif
                @if($cardImage)
                    <img src="{{ $cardImage }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                    <img src="{{ $cardImage }}" alt="{{ $article->title }}" loading="lazy" decoding="async">
                @else
                    <div class="article-image-placeholder" aria-hidden="true"><i class="far fa-newspaper"></i></div>
                @endif
                @if($cardUrl)
                    </a>
                @endif
            </div>
            <div class="content">
                <div class="inner">
                    @if($cardDate)
                        <div class="post-meta">
                            @if($article->publishedAtYear && $article->publishedAtMonth)
                                <a class="article-archive-link" href="{{ route('articles.archive', ['locale' => app()->getLocale(), 'year' => $article->publishedAtYear, 'month' => $article->publishedAtMonth]) }}"><time class="date" datetime="{{ $article->publishedAtIso }}">{{ $cardDate }}</time></a>
                            @else
                                <time class="date" datetime="{{ $article->publishedAtIso }}">{{ $cardDate }}</time>
                            @endif
                        </div>
                    @endif
                    <h2 class="h4 title">
                        @if($cardUrl)
                            <a href="{{ $cardUrl }}">{{ $article->title }}</a>
                        @else
                            {{ $article->title }}
                        @endif
                    </h2>
                    @if(($showExcerpt ?? false) && filled($article->shortDescription))
                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($article->shortDescription), 100) }}</p>
                    @endif
                    @if($cardUrl)
                        <a href="{{ $cardUrl }}" class="read-more" aria-label="{{ __('article::front.read_more') }}: {{ $article->title }}">{{ __('article::front.read_more') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </article>
</div>
