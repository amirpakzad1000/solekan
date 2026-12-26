@php
    $previousUrl = $previousArticle?->url();
    $nextUrl = $nextArticle?->url();
@endphp
@if($previousUrl || $nextUrl)
    <nav class="nav-links article-navigation" aria-label="{{ __('article::messages.show.article_navigation') }}">
        @if($previousUrl)
            <div class="prev">
                <a href="{{ $previousUrl }}" rel="prev">
                    <span class="article-navigation-label">{{ __('article::messages.show.previous_article') }}</span>
                    {{ $previousArticle->title }}
                </a>
            </div>
        @endif
        @if($nextUrl)
            <div class="next">
                <a href="{{ $nextUrl }}" rel="next">
                    <span class="article-navigation-label">{{ __('article::messages.show.next_article') }}</span>
                    {{ $nextArticle->title }}
                </a>
            </div>
        @endif
    </nav>
@endif
