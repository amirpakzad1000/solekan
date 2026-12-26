{{-- Creovibe page title shared across Article routes. --}}
<section class="page-title article-page-title">
    <div class="bg bg-video" aria-hidden="true">
        <video autoplay muted loop playsinline preload="none"><source src="{{ asset('front/assets/images/resource/bg-video1.mp4') }}" type="video/mp4"></video>
    </div>
    <div class="container">
        <div class="title-outer text-center">
            @if($detailHero ?? false)
                <div class="h1 title">{{ $heading }}</div>
            @else
                <h1 class="title">{{ $heading }}</h1>
            @endif
            <ul class="page-breadcrumb">
                <li><a href="{{ route('front.home', ['locale' => app()->getLocale()]) }}">{{ __('article::messages.breadcrumbs.home') }}</a></li>
                @if(filled($currentCrumb ?? null))
                    <li><a href="{{ route('articles.index', ['locale' => app()->getLocale()]) }}">{{ __('article::messages.breadcrumbs.articles') }}</a></li>
                    <li aria-current="page">{{ $currentCrumb }}</li>
                @else
                    <li aria-current="page">{{ __('article::messages.breadcrumbs.articles') }}</li>
                @endif
            </ul>
        </div>
    </div>
</section>
