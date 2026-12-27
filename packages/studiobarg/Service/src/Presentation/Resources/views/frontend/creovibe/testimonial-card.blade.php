<article class="testimonial-block-four">
    <div class="inner-block">
        <div class="quote-icon"><img src="{{ asset('front/assets/images/icons/quote-icon3.png') }}" alt="" loading="lazy" decoding="async"></div>
        @if($testimonial['rating'] !== null)
            <div class="review-box">
                <div class="review" aria-label="{{ $testimonial['rating'] }}/5">
                    @for($star = 1; $star <= $testimonial['rating']; $star++)
                        <div class="icon"><img src="{{ asset('front/assets/images/icons/star2.png') }}" alt="" loading="lazy" decoding="async"></div>
                    @endfor
                    <span class="ms-2">{{ $testimonial['rating'] }}/5</span>
                </div>
            </div>
        @endif
        <blockquote class="text text-break" style="white-space:pre-line">{{ $testimonial['quote'] }}</blockquote>
        <div class="author-info">
            <div class="info">
                <h3 class="h4 name">{{ $testimonial['name'] }}</h3>
                @if($testimonial['position'] !== '')<span class="designation">{{ $testimonial['position'] }}</span>@endif
                @if($sourceUrl = $safeLink($testimonial['source_url']))
                    <div class="mt-2"><a class="service-button-one" href="{{ $sourceUrl }}">{{ $fa ? 'منبع نظر' : 'Review source' }}</a></div>
                @endif
            </div>
        </div>
    </div>
</article>
