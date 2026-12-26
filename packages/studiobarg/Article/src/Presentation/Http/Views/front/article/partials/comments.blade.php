@php
    $ratingSummary = $ratingSummary ?? null;
    $articleIdForRating = (string) ($articleDetail->article->id ?? '');
    $ratingMax = (int) config('comments.rating.max', 5);
    $ratingAvg = $ratingSummary ? (float) ($ratingSummary['rating_avg'] ?? 0) : 0.0;
    $ratingCount = $ratingSummary ? (int) ($ratingSummary['rating_count'] ?? 0) : 0;
    $htmlDir = app()->getLocale() === 'fa' ? 'rtl' : 'ltr';
@endphp

@if($ratingSummary !== null || isset($commentsData))
    <section class="comment-one article-comments mt-5" id="article-comments">
        @if($ratingSummary !== null)
            <div class="article-rating-card mb-4" aria-label="{{ __('article::messages.show.rating_label') }}">
                <div class="article-rating-visual" aria-hidden="true">
                    @for($s = 1; $s <= $ratingMax; $s++)
                        <span class="article-rating-star-display {{ $ratingAvg >= $s ? 'filled' : '' }}">★</span>
                    @endfor
                </div>
                <span class="article-rating-avg">{{ number_format($ratingAvg, 1) }}/{{ $ratingMax }}</span>
                <span>({{ $ratingCount }} {{ __('article::messages.show.ratings_label') }})</span>
            </div>
        @endif
        @isset($commentsData)
            @include('comments::components.comment-list', [
                'commentsData' => $commentsData,
                'type' => 'article',
                'targetId' => $articleIdForRating,
                'maxDepth' => 6,
                'htmlDir' => $htmlDir,
            ])
            <div class="comment-form mt-5">
                @include('comments::components.comment-form', [
                    'type' => 'article',
                    'targetId' => $articleIdForRating,
                    'showStarRating' => true,
                    'ratingAvg' => $ratingAvg,
                    'ratingCount' => $ratingCount,
                    'ratingMax' => $ratingMax,
                    'htmlDir' => $htmlDir,
                    'msgSaved' => __('article::messages.show.rating_saved'),
                    'msgError' => __('article::messages.show.rating_error'),
                    'msgThrottle' => __('article::messages.show.rating_throttle'),
                ])
            </div>
        @endisset
    </section>
@endif
