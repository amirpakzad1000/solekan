@include('article::front.article.partials.styles')
<section class="blog-section denge-fade pb-90" id="blog">
    <div class="container">
        <div class="row g-24">
            @forelse($articles as $article)
                @include('article::front.article.partials.card', ['article' => $article])
            @empty
                <div class="col-12 text-center py-5">
                    <h2 class="h3 mb-3">{{ __($emptyMessage) }}</h2>
                    @if($emptyDescription)
                        <p>{{ __($emptyDescription) }}</p>
                    @endif
                    <a class="theme-btn-six mt-3" href="{{ route('articles.index', ['locale' => app()->getLocale()]) }}">{{ __('article::front.back_to_articles') }}</a>
                </div>
            @endforelse
        </div>
        @if($articles->hasPages())
            <div class="article-pagination mt-4">
                {{ $articles->withQueryString()->onEachSide(1)->links('vendor.pagination.bootstrap-4') }}
            </div>
        @endif
    </div>
</section>
