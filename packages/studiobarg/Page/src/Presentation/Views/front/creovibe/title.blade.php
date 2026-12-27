<section class="page-title">
    <div class="bg bg-video" aria-hidden="true">
        @if($pageVm->heroImageUrl)
            <img class="page-hero-image" src="{{ $pageVm->heroImageUrl }}" alt="">
        @else
            <video autoplay muted loop playsinline preload="metadata" tabindex="-1">
                <source src="{{ asset('front/assets/images/resource/bg-video1.mp4') }}" type="video/mp4">
            </video>
        @endif
    </div>
    <div class="container">
        <div class="title-outer text-center">
            <h1 class="title">{{ $pageVm->title }}</h1>
            <nav aria-label="{{ $fa ? 'مسیر صفحه' : 'Breadcrumb' }}">
                <ul class="page-breadcrumb">
                    <li><a href="{{ route('front.home', ['locale' => $locale]) }}">{{ $fa ? 'خانه' : 'Home' }}</a></li>
                    <li aria-current="page">{{ $pageVm->title }}</li>
                </ul>
            </nav>
        </div>
    </div>
</section>
