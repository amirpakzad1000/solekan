{{-- Related Works Block --}}
<section class="portfolio-related-works-section section-padding">
    <div class="container">
        <div class="row justify-content-center mb-4">
            <div class="col-lg-8 text-center">
                <h3 class="wow fadeInUp" data-wow-delay=".3s">{{ __('سایر پروژه‌های ما') }}</h3>
                <p class="wow fadeInUp" data-wow-delay=".5s">{{ __('نمونه‌کارهای بیشتر را مشاهده کنید.') }}</p>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-6 text-center">
                <a href="{{ route('front.portfolios.index', ['locale' => app()->getLocale()]) }}" class="theme-btn">
                    {{ __('مشاهده همه نمونه‌کارها') }} <i class="far fa-arrow-left"></i>
                </a>
            </div>
        </div>
    </div>
</section>
