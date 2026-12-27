@if($images->isNotEmpty())
    <div class="content mt-40">
        @if($images->count() === 1)
            <figure class="image"><img class="w-100" src="{{ $images->first() }}" alt="{{ $imageAlt }}" loading="lazy" decoding="async"></figure>
        @else
            <div class="swiper project-image-slider pb-0">
                <div class="swiper-wrapper">
                    @foreach($images as $image)
                        <div class="swiper-slide">
                            <figure class="image"><img class="w-100" src="{{ $image }}" alt="{{ $imageAlt }}" loading="lazy" decoding="async"></figure>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
