@extends(config('service.presentation.front_layout', 'service::layouts.standalone'))
@section('creovibe-home', '1')

@php
    $locale = $locale ?? app()->getLocale();
    $fa = $locale === 'fa';
    $translation = $service->translations->firstWhere('locale', $locale);
    $pageTitle = $translation?->title ?? $service->title;
    $listTitle = $fa ? 'خدمات' : 'Services';
    $contactUrl = route('pages.contact', ['locale' => $locale]);
    $breadcrumbs = [['label' => $listTitle, 'url' => route('services.index', ['locale' => $locale])]];
    if ($service->category?->slug) {
        $breadcrumbs[] = ['label' => $service->category->title ?? $service->category->name, 'url' => route('services.category.show', ['locale' => $locale, 'slug' => $service->category->slug])];
    }
    $breadcrumbs[] = ['label' => $pageTitle];
    $hero = $service->heroDataForLocale($locale);
    $heroImage = $service->hero_image_url;
    $bannerImage = $service->banner_webp_url ?: $service->banner_url;
    $featuredImage = $service->featured_image_webp_url ?: $service->featured_image_url;
    if ($service->hasMedia('hero_1')) {
        $heroImage = app(\Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface::class)->resolveForModel($service, 'hero_1', 'public') ?: $heroImage;
    }
    if ($service->hasMedia('banner')) {
        $bannerImage = app(\Studiobarg\Media\Application\Services\PublicMediaUrlResolverInterface::class)->resolveForModel($service, 'banner', 'public') ?: $bannerImage;
    }
    $mainImage = $heroImage ?: $bannerImage ?: $featuredImage;
    $renderer = app(\Studiobarg\Service\Application\Services\ServiceContentRenderer::class);
    // All stored rich content goes through the existing sanitizer. Keep the page's H1 unique.
    $renderContent = static fn ($value) => preg_replace('/<(\/?)[hH]1(?=[\s>])/', '<$1h2', $renderer->render($value, $locale));
    $safeLink = static function ($value) {
        if (!is_string($value) || trim($value) === '') return null;
        $value = trim($value);
        // Reject scheme-relative URLs, control characters, backslashes, and unsafe schemes.
        if (preg_match('/[\x00-\x20\\\\]/', $value)) return null;
        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) return $value;
        if (str_starts_with($value, '#')) return $value;
        return filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true) ? $value : null;
    };
    $mediaUrl = static fn ($media) => $media->hasGeneratedConversion('public') ? $media->getUrl('public') : $media->getUrl();
    $gallery = collect([$service->hero_image2_url, $service->hero_image3_url, $bannerImage, $featuredImage])
        ->merge($service->getMedia('gallery')->filter(fn ($media) => str_starts_with($media->mime_type, 'image/'))->map($mediaUrl))
        ->filter(fn ($url) => $url && $url !== $mainImage)->unique()->values();
    $sections = $service->sections
        ->filter(fn ($section) => $section->is_active && trim((string) $section->translations->firstWhere('locale', $locale)?->title) !== '')
        ->sortBy([['order', 'asc'], ['id', 'asc']])->values();
    $pricingSection = $sections->firstWhere('type', 'pricing');
    $plans = $service->plans->filter(fn ($plan) => $plan->is_active && $plan->translations->contains('locale', $locale));
    $relatedServices = $relatedServices ?? collect();
@endphp

@section('title', ($service->meta_title ?: $pageTitle) . ' | ' . config('app.name'))
@section('description', $service->meta_description ?: $translation?->short_description)
@include('service::frontend.creovibe.assets')

@push('head')
    @if($mainImage)
        <link rel="preload" as="image" href="{{ $mainImage }}" fetchpriority="high">
    @endif
    @if(config('service.presentation.host_assets', false))
    @vite(['resources/css/editorjs-article.css'])
@endif
@endpush

@section('content')
    @include('service::frontend.creovibe.page-title')
    <section class="services-details pt-120 pb-80">
        <div class="container">
            <div class="row">
                <aside class="col-lg-4">
                    @include('service::frontend.creovibe.sidebar')
                </aside>
                <div class="col-lg-8">
                    <div class="services-details__content">
                        <section class="service-hero-section">
                            @if($mainImage)
                                <div class="service-details-image fix {{ !$service->hero_image2_url && !$service->hero_image3_url ? 'service-hero-single-frame' : '' }}">
                                    <img data-speed=".8" src="{{ $mainImage }}" alt="{{ $pageTitle }}" fetchpriority="high" decoding="async">
                                </div>
                            @endif
                            @include('service::frontend.creovibe.sec-title', [
                                'subtitle' => $hero['badge'] ?? '',
                                'title' => $hero['title'] ?? ($fa ? 'معرفی خدمت' : 'Service Overview'),
                                'description' => $hero['description'] ?? $translation?->short_description,
                                'extraClass' => 'mt-4',
                            ])
                            @if(!empty($hero['features']) && is_array($hero['features']))
                                <ul class="list-unstyled">
                                    @foreach($hero['features'] as $feature)
                                        @if(is_string($feature) && trim($feature) !== '')<li><i class="fa fa-check" aria-hidden="true"></i> {{ $feature }}</li>@endif
                                    @endforeach
                                </ul>
                            @endif
                            @if(!empty($hero['stats_number']) || !empty($hero['stats_title']) || !empty($hero['stats_subtitle']))
                                <p class="text"><strong>{{ $hero['stats_number'] ?? '' }} {{ $hero['stats_title'] ?? '' }}</strong> {{ $hero['stats_subtitle'] ?? '' }}</p>
                            @endif
                            @if(!empty($hero['button_text']) || !empty($hero['button_link']))
                                <a class="theme-btn-one" href="{{ $safeLink($hero['button_link'] ?? null) ?: $contactUrl }}">{{ $hero['button_text'] ?? ($fa ? 'درخواست مشاوره' : 'Request consultation') }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                            @endif
                        </section>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="services-details__content">
                        @if($translation?->description)
                            <div class="content mt-40 service-editor-content-section">
                                <div class="text article-content">{!! $renderContent($translation->description) !!}</div>
                            </div>
                        @endif
                        @include('service::frontend.creovibe.gallery', ['images' => $gallery, 'imageAlt' => $pageTitle])
                        @if($service->demo_video_url)
                            <div class="content mt-40"><video class="w-100" controls playsinline preload="none" @if($mainImage)poster="{{ $mainImage }}"@endif src="{{ $service->demo_video_url }}"></video></div>
                        @endif
                        @foreach($service->getMedia('gallery')->filter(fn ($media) => str_starts_with($media->mime_type, 'video/')) as $video)
                            <div class="content mt-40"><video class="w-100" controls playsinline preload="none" src="{{ $video->getUrl() }}"></video></div>
                        @endforeach
                        @foreach($sections as $section)
                            @if($section->type === 'pricing')
                                @if($section->id === $pricingSection?->id)
                                    @php $pricingTranslation = $section->translations->firstWhere('locale', $locale); @endphp
                                    @include('service::frontend.creovibe.plans', [
                                        'pricingSubtitle' => $pricingTranslation?->subtitle,
                                        'pricingTitle' => $pricingTranslation?->title,
                                        'pricingDescription' => $pricingTranslation?->description,
                                        'fullWidth' => true,
                                    ])
                                @endif
                            @else
                                @include('service::frontend.creovibe.section', ['section' => $section])
                            @endif
                        @endforeach
                        @include('service::frontend.creovibe.growth')
                        @unless($pricingSection)
                            {{-- Preserve the old bottom-of-page plans when no active placement is configured. --}}
                            @include('service::frontend.creovibe.plans', ['fullWidth' => true])
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    // The theme owns accordion animation; add keyboard support and keep ARIA in sync.
    document.querySelectorAll('.service-creovibe-accordion').forEach(function (accordion) {
        var buttons = accordion.querySelectorAll('.acc-btn');
        function sync() {
            buttons.forEach(function (button) {
                button.setAttribute('aria-expanded', button.classList.contains('active') ? 'true' : 'false');
            });
        }
        buttons.forEach(function (button) {
            button.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    button.click();
                }
            });
        });
        new MutationObserver(sync).observe(accordion, {attributes: true, subtree: true, attributeFilter: ['class']});
        sync();
    });
</script>
@endpush
