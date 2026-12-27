<!-- Testimonials Section -->
<section class="testimonial-section-4 fix section-padding">
    <div class="container">
        <div class="section-title text-center">
            <span class="sub-content wow fadeInUp">
                <img src="{{ asset('front/assets/img/bale.png') }}" alt="icon" loading="lazy" decoding="async">
                @lang('service::front.testimonials_subtitle')
            </span>
            <h2 class="text-white wow fadeInUp" data-wow-delay=".3s">
                @lang('service::front.testimonials_title')
            </h2>
        </div>
    </div>
    @php $testimonials = trans('service::front.testimonials'); @endphp
    <div class="swiper testimonial-slider-4">
        <div class="swiper-wrapper">
            @foreach($testimonials as $index => $item)
                <div class="swiper-slide">
                    <div class="testimonial-box-items">
                        <div class="testimonial-content">
                            <div class="author-image">
                                <img src="{{ asset('front/assets/img/testimonial/client' . ($index > 0 ? '-' . ($index + 3) : '') . '.png') }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                                <div class="content">
                                    <h5>{{ $item['name'] }} <span>/ {{ $item['role'] }}</span></h5>
                                </div>
                            </div>
                            <p>{{ $item['content'] }}</p>
                            <div class="star">
                                @for($i = 0; $i < ($item['rating'] ?? 5); $i++)
                                    <i class="fas fa-star"></i>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="swiper testimonial-slider-5">
        <div class="swiper-wrapper">
            @foreach($testimonials as $index => $item)
                <div class="swiper-slide">
                    <div class="testimonial-box-items">
                        <div class="testimonial-content">
                            <div class="author-image">
                                <img src="{{ asset('front/assets/img/testimonial/client-' . ($index + 7) . '.png') }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                                <div class="content">
                                    <h5>{{ $item['name'] }} <span>/ {{ $item['role'] }}</span></h5>
                                </div>
                            </div>
                            <p>{{ $item['content'] }}</p>
                            <div class="star">
                                @for($i = 0; $i < ($item['rating'] ?? 5); $i++)
                                    <i class="fas fa-star"></i>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
