@extends('Front::layout.master')

@section('creovibe-home', '1')
@section('title', $metaTitle ?? $pageVm->seoTitle ?? $pageVm->title)
@section('description', $pageVm->seoDescription ?: ($metaDescription ?? $pageVm->title))
@include('Page::front.creovibe.assets')

@php
    $locale = $pageVm->locale;
    $fa = $locale === 'fa';
    // Intro is plain text in this template; do not inject arbitrary CMS attributes/HTML.
    $intro = trim(html_entity_decode(strip_tags(preg_replace('~</(?:p|h[1-6]|li|div)>|<br\s*/?>~i', "\n", $pageVm->bodyHtml ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $images = $pageVm->sectionImages;
    $image1 = $images['about_grid_1'] ?? $pageVm->galleryImageUrls[0] ?? asset('front/assets/images/resource/about3-1.png');
    $image2 = $images['about_grid_2'] ?? $images['about_grid_3'] ?? $pageVm->galleryImageUrls[1] ?? asset('front/assets/images/resource/about3-2.png');
@endphp

@section('content')
    <div class="page-creovibe-about">
        @include('Page::front.creovibe.title')
        <section class="about-section-three">
            <div class="container">
                <div class="row">
                    <div class="image-column col-xl-5">
                        <div class="inner-column">
                            <div class="shape2 bounce-x"><img src="{{ asset('front/assets/images/icons/shape14.png') }}" alt=""></div>
                            <div class="sec-title">
                                <div class="sub-title denge-words">{{ __('front::messages.about_page.section_label') }}</div>
                            </div>
                            <div class="image-box">
                                <div class="image1 img-reveal"><img src="{{ $image1 }}" alt="" decoding="async"></div>
                                <div class="image2 img-reveal"><img src="{{ $image2 }}" alt="" loading="lazy" decoding="async"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6 offset-xl-1">
                        <div class="content-column">
                            <div class="inner-column denge-fade">
                                <h2 class="title2 text-reveal-anim">{{ __('front::messages.about_page.welcome_title') }}</h2>
                                <div class="bottom-box">
                                    <div class="content-box no-counter">
                                        <div class="text page-copy">{{ $intro ?: __('front::messages.about_page.welcome_lead') }}</div>
                                        @if(\Illuminate\Support\Facades\Route::has('services.index'))
                                            <a href="{{ route('services.index', ['locale' => $locale]) }}" class="theme-btn-one">{{ __('front::messages.about_page.view_listings') }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @include('Page::front.creovibe.about-team')
        {{-- Awards and numerical experience need verified content; no sample claims. --}}
        @include('Page::front.creovibe.about-services')
    </div>
@endsection
