<section class="page-title">
    <div class="bg bg-video" aria-hidden="true">
        <video autoplay muted loop playsinline preload="none"><source src="{{ asset('front/assets/images/resource/bg-video1.mp4') }}" type="video/mp4"></video>
    </div>
    <div class="container">
        <div class="title-outer text-center">
            <h1 class="title">{{ $pageTitle }}</h1>
            <nav aria-label="{{ $fa ? 'مسیر صفحه' : 'Breadcrumb' }}">
                <ul class="page-breadcrumb">
                    <li><a href="{{ route('front.home', ['locale' => $locale]) }}">{{ $fa ? 'خانه' : 'Home' }}</a></li>
                    @foreach($breadcrumbs as $crumb)
                        <li>@if(!empty($crumb['url']))<a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>@else<span aria-current="page">{{ $crumb['label'] }}</span>@endif</li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>
</section>
