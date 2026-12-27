<section class="page-title">
    <div class="bg bg-video" aria-hidden="true"><video autoplay muted loop playsinline preload="none"><source src="{{ asset('front/assets/images/resource/bg-video1.mp4') }}" type="video/mp4"></video></div>
    <div class="container">
        <div class="title-outer text-center">
            <h1 class="title">{{ $heading }}</h1>
            <ul class="page-breadcrumb">
                <li><a href="{{ route('front.home', ['locale' => $locale]) }}">{{ $locale === 'fa' ? 'خانه' : 'Home' }}</a></li>
                @if($detail ?? false)
                    <li><a href="{{ route('front.portfolios.index', ['locale' => $locale]) }}">{{ $listLabel }}</a></li>
                @endif
                <li aria-current="page">{{ $heading }}</li>
            </ul>
        </div>
    </div>
</section>
