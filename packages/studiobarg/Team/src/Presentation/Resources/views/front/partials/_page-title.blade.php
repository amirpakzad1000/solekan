@php
    $teamAssets = config('team.presentation.assets_root');
    $homeRoute = config('team.presentation.home_route');
@endphp
@if(filled($teamAssets))
    @push('styles')
        <link rel="stylesheet" href="{{ asset(rtrim($teamAssets, '/') . '/css/team-creovibe.css') }}">
    @endpush
@endif

<section class="page-title team-creovibe-page-title">
    @if(filled($teamAssets))
        <div class="bg bg-video" aria-hidden="true">
            <video autoplay muted loop playsinline preload="none">
                <source src="{{ asset(rtrim($teamAssets, '/') . '/images/resource/bg-video1.mp4') }}" type="video/mp4">
            </video>
        </div>
    @endif
    <div class="container">
        <div class="title-outer text-center">
            <h1 class="title">{{ $pageTitle }}</h1>
            <nav aria-label="{{ __('team::team.breadcrumb_label') }}">
                <ul class="page-breadcrumb">
                    @if(filled($homeRoute) && \Illuminate\Support\Facades\Route::has($homeRoute))
                        <li><a href="{{ route($homeRoute, ['locale' => $locale]) }}">{{ __('team::team.archive.breadcrumb_home') }}</a></li>
                    @endif
                    @foreach($breadcrumbs as $crumb)
                        <li>
                            @if(isset($crumb['url']))
                                <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                            @else
                                <span aria-current="page">{{ $crumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>
</section>
