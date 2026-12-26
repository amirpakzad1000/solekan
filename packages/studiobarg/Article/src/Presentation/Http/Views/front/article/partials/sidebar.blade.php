<aside class="sidebar" aria-label="{{ __('article::messages.breadcrumbs.articles') }}">
    <div class="sidebar__single sidebar__search">
        <form action="{{ route('articles.search', ['locale' => app()->getLocale()]) }}" method="GET" class="sidebar__search-form" role="search">
            <input type="search" name="q" placeholder="{{ __('article::messages.sidebar.search_placeholder') }}" aria-label="{{ __('article::messages.sidebar.search') }}" value="{{ request('q') }}">
            <button type="submit" aria-label="{{ __('article::messages.sidebar.search') }}"><i class="lnr-icon-search"></i></button>
        </form>
    </div>
    @php
        $sidebarLatest = collect($recentArticles ?? [])->filter(fn ($recent) => $recent->id !== $articleVm->id && $recent->url())->take(3);
    @endphp
    @if($sidebarLatest->isNotEmpty())
        <div class="sidebar__single sidebar__post">
            <h2 class="h3 sidebar__title">{{ __('article::messages.sidebar.latest_posts') }}</h2>
            <ul class="sidebar__post-list list-unstyled">
                @foreach($sidebarLatest as $recent)
                        <li>
                            @php
                                $recentImage = $recent->cardImagePath;
                                if ($recentImage === 'front/img/placeholder/article-placeholder.jpg' && !is_file(public_path($recentImage))) {
                                    $recentImage = null;
                                }
                            @endphp
                            @if($recentImage)
                                <div class="sidebar__post-image"><img src="{{ str_starts_with($recentImage, '/') ? $recentImage : asset($recentImage) }}" alt="" loading="lazy" decoding="async"></div>
                            @endif
                            <div class="sidebar__post-content">
                                <div class="h3">
                                    @if($recent->authorName)
                                        <span class="sidebar__post-content-meta"><i class="fas fa-user-circle"></i> {{ $recent->authorName }}</span>
                                    @endif
                                    <a href="{{ $recent->url() }}">{{ $recent->title }}</a>
                                </div>
                            </div>
                        </li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(!empty($categories) && count($categories) > 0)
        <div class="sidebar__single sidebar__category">
            <h2 class="h3 sidebar__title">{{ __('article::messages.sidebar.categories') }}</h2>
            <ul class="sidebar__category-list list-unstyled">
                @foreach($categories as $cat)
                    @php $categoryParam = $cat->slug ?? $cat->id; @endphp
                    <li @class(['active' => (string) $categoryParam === (string) $articleVm->categoryRouteParam])>
                        <a href="{{ route('articles.category', ['locale' => app()->getLocale(), 'category' => $categoryParam]) }}">
                            {{ $cat->name }}
                            <span class="fa-light {{ app()->getLocale() === 'fa' ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(!empty($tagsData))
        <div class="sidebar__single sidebar__tags">
            <h2 class="h3 sidebar__title">{{ __('article::messages.sidebar.tags') }}</h2>
            <div class="sidebar__tags-list">
                @foreach($tagsData as $tItem)
                    <a href="{{ route('articles.tag.show', ['locale' => app()->getLocale(), 'tag' => $tItem['slug']]) }}">{{ $tItem['name'] }}</a>
                @endforeach
            </div>
        </div>
    @endif
</aside>
