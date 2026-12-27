<!-- Call to Action Section -->
<section class="cta-marketing-section fix section-padding">
    <div class="container">
        <div class="cta-marketing-wrapper">
            <div class="content">
                <h2 class="text-white wow fadeInUp" data-wow-delay=".3s">
                    @lang('service::front.cta_partial_title')
                </h2>
                <p class="text-white wow fadeInUp" data-wow-delay=".5s">
                    @lang('service::front.cta_partial_description')
                </p>
            </div>
            <div class="thumb wow fadeInUp" data-wow-delay=".6s">
                <img src="{{ asset('front/assets/img/cta/cta-marketing.png') }}" alt="Call to Action" loading="lazy" decoding="async">
                <div class="circle-shape">
                    <img src="{{ asset('front/assets/img/cta/circle-shape.png') }}" alt="shape" loading="lazy" decoding="async">
                </div>
            </div>
            <a href="{{ route('pages.contact', ['locale' => app()->getLocale()]) }}" class="theme-btn bg-2 wow fadeInUp" data-wow-delay=".7s">
                @lang('service::front.contact_us') <i class="far fa-arrow-left"></i>
            </a>
        </div>
    </div>
</section>
