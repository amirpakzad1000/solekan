@extends(config('service.presentation.front_layout', 'service::layouts.standalone'))

{{-- The existing Front v2 marker means Creovibe-only assets (not just Home). --}}
@section('creovibe-home', '1')

@php
    $locale = $locale ?? app()->getLocale();
    $fa = $locale === 'fa';
    $listTitle = $fa ? 'خدمات' : 'Services';
    $seoEntity = $category ?? null;
    $categoryName = isset($category) ? ($category->title ?? $category->name ?? $listTitle) : null;
    $pageTitle = $categoryName ?: $listTitle;
    $breadcrumbs = isset($category)
        ? [['label' => $listTitle, 'url' => route('services.index', ['locale' => $locale])], ['label' => $pageTitle]]
        : [['label' => $listTitle]];
@endphp

@section('title', ($category->meta_title ?? $pageTitle) . ' | ' . config('app.name'))
@section('description', $category->meta_description ?? ($fa ? 'خدمات استودیو برگ' : 'StudioBarg services'))

@include('service::frontend.creovibe.assets')

@section('content')
    @include('service::frontend.creovibe.page-title')
    <section class="services-section denge-fade">
        <div class="container">
            <div class="row g-24">
                @forelse($services as $item)
                    @php
                        $translation = $item->translations->firstWhere('locale', $locale);
                        $icon = $item->icon_webp_url ?: $item->icon_url ?: asset('front/assets/images/icons/service-icon1-' . (($loop->index % 5) + 1) . '.png');
                        $url = $item->path();
                    @endphp
                    <div class="col-xl-4 col-md-6">
                        <article class="service-block denge-fade">
                            <div class="inner-block">
                                <div class="shape1"><img src="{{ asset('front/assets/images/icons/shape1.png') }}" alt="" loading="lazy"></div>
                                <div class="icon"><img src="{{ $icon }}" alt="" loading="lazy" decoding="async"></div>
                                <h2 class="h4 title"><a href="{{ $url }}">{{ $translation?->title }}</a></h2>
                                @if($translation?->short_description)
                                    <div class="text">{{ strip_tags($translation->short_description) }}</div>
                                @endif
                                <a href="{{ $url }}" class="service-button-one" aria-label="{{ ($fa ? 'اطلاعات بیشتر درباره ' : 'Learn more about ') . $translation?->title }}">{{ $fa ? 'اطلاعات بیشتر' : 'Read More' }} <i class="fa-light fa-arrow-right" aria-hidden="true"></i></a>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12"><p>{{ $fa ? 'خدمتی یافت نشد.' : 'No services found.' }}</p>
                        @if(request()->hasAny(['q', 'category_ids']))
                            <a href="{{ route('services.index', ['locale' => $locale]) }}">{{ $fa ? 'مشاهده همه خدمات' : 'View all services' }}</a>
                        @endif
                    </div>
                @endforelse
                <div class="col-xl-4 col-md-6">
                    <div class="service-contect-box">
                        <div class="text">{{ $fa ? 'برای انتخاب خدمات متناسب با نیاز کسب‌وکارتان با ما در ارتباط باشید.' : 'Talk to us about the right service for your business.' }}</div>
                        <a href="{{ route('pages.contact', ['locale' => $locale]) }}" class="theme-btn-one">{{ $fa ? 'تماس با ما' : 'Contact Us' }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                </div>
            </div>
            @if($services->hasPages())
                <div class="d-flex justify-content-center mt-5">
                    {{ $services->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>
@endsection
