{{-- Call to Action Block --}}
<section class="portfolio-cta-section section-padding bg-cover" style="background-image: url('{{ asset('front/assets/img/cta-bg.jpg') }}');">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="cta-content">
                    <h2 class="wow fadeInUp" data-wow-delay=".3s">{{ __('پروژه بعدی شما را شروع کنیم؟') }}</h2>
                    <p class="wow fadeInUp" data-wow-delay=".5s">{{ __('با ما تماس بگیرید تا درباره نیازهای پروژه شما صحبت کنیم.') }}</p>
                    <a href="{{ route('pages.contact', ['locale' => app()->getLocale()]) }}" class="theme-btn wow fadeInUp" data-wow-delay=".7s">
                        {{ __('تماس با ما') }} <i class="far fa-arrow-left"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
