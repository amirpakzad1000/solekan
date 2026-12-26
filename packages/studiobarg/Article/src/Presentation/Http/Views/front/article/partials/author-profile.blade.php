@if(!empty($authorProfile))
    <section class="article-author-card mt-4" aria-label="{{ __('article::messages.show.about_author') }}">
        @if(!empty($authorProfile['avatar']))
            <img class="article-author-avatar" src="{{ $authorProfile['avatar'] }}" alt="" width="76" height="76" loading="lazy" decoding="async">
        @else
            <span class="article-author-avatar article-author-placeholder" aria-hidden="true">{{ mb_substr($authorProfile['name'], 0, 1) }}</span>
        @endif
        <div>
            <h2 class="h5 mb-2">{{ $authorProfile['name'] }}</h2>
            @if(filled($authorProfile['bio']))
                <p class="mb-2">{{ $authorProfile['bio'] }}</p>
            @endif
            @if($articleVm->authorId)
                <a class="read-more" href="{{ route('articles.author', ['locale' => $locale, 'author_id' => $articleVm->authorId]) }}">{{ __('article::messages.show.author_articles') }}</a>
            @endif
        </div>
    </section>
@endif
