@php
    $presentation = \Studiobarg\Service\Presentation\Support\ServiceSectionPresentation::class;
    $sectionTranslation = $section->translations->firstWhere('locale', $locale);
    $sectionTitle = $sectionTranslation?->title;
    $settings = is_array($section->settings) ? $section->settings : [];
    $sectionType = $presentation::type($section->type);
    $textLayout = $presentation::textLayout($settings, $section->type);
    $featureLayout = $presentation::featureLayout($settings, $section->type);
    $features = $settings['features'] ?? [];
    $faqs = $settings['faqs'] ?? [];
    $sectionMedia = $section->getMedia('section_gallery');
    $sectionImages = collect([$section->image_webp_url])
        ->merge($sectionMedia->filter(fn ($media) => str_starts_with($media->mime_type, 'image/'))->map($mediaUrl))
        ->filter()->unique()->values();
    $sectionVideo = $section->getFirstMedia('section_video');
    $videoUrl = $safeLink($section->direct_video_url);
    $sectionButton = $safeLink($sectionTranslation?->button_link);
    $splitImage = $sectionType === 'text' && $textLayout !== 'stacked' ? $sectionImages->first() : null;
@endphp

@if($sectionType === 'faq')
    @include('service::frontend.creovibe.faq')
@elseif($sectionType === 'portfolio')
    @if($section->id === ($portfolioSectionId ?? null))
        @include('service::frontend.creovibe.related-portfolio', ['cards' => $relatedPortfolioCards ?? []])
    @endif
@elseif($sectionType === 'statistics')
    @include('service::frontend.creovibe.statistics')
@elseif($sectionType === 'plan_comparison')
    @if($section->id === ($comparisonSectionId ?? null))
        @include('service::frontend.creovibe.plan-comparison')
    @endif
@elseif($sectionType === 'related_services')
    @if($section->id === ($relatedSectionId ?? null))
        @include('service::frontend.creovibe.related-services')
    @endif
@elseif($sectionType === 'related_articles')
    @if($section->id === ($articlesSectionId ?? null) && !empty($relatedArticleLinks))
        <section class="content mt-40 related-content-links" aria-labelledby="section-title-{{ $section->id }}">
            @include('service::frontend.creovibe.sec-title', [
                'subtitle' => $sectionTranslation?->subtitle,
                'title' => $sectionTitle,
                'titleId' => 'section-title-' . $section->id,
                'description' => $sectionTranslation?->description,
            ])
            @include('Common::partials.related-content-list', ['links' => $relatedArticleLinks])
        </section>
    @endif
@elseif($sectionType === 'comments')
    @if($section->id === ($commentsSectionId ?? null))
        @include('service::frontend.creovibe.comments')
    @endif
@elseif($sectionType === 'team')
    @if($section->id === ($teamSectionId ?? null))
        @include('service::frontend.creovibe.team')
    @endif
@elseif($sectionType === 'testimonials')
    @include('service::frontend.creovibe.testimonials')
@elseif($sectionType === 'cta')
    <section class="content mt-40 border rounded p-4" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle'),
            'title' => $sectionTitle,
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        @if($sectionButton || !$sectionTranslation?->button_link)
            <a class="theme-btn-one mt-3" href="{{ $sectionButton ?: $contactUrl }}">
                {{ $sectionTranslation?->button_text ?: ($fa ? 'درخواست مشاوره' : 'Request consultation') }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i>
            </a>
        @endif
    </section>
@else
    <section class="content mt-40" aria-labelledby="section-title-{{ $section->id }}">
        @if($splitImage)
            @include('service::frontend.creovibe.sec-title', [
                'subtitle' => data_get($sectionTranslation, 'subtitle'),
                'title' => $sectionTitle,
                'titleId' => 'section-title-' . $section->id,
            ])
            <div class="row g-4 align-items-center">
                <div class="col-lg-6 {{ $textLayout === 'image_start' ? 'order-lg-2' : 'order-lg-1' }}">
                    @if($sectionTranslation?->description)<div class="text article-content">{!! $renderContent($sectionTranslation->description) !!}</div>@endif
                    @if($sectionButton && $sectionTranslation?->button_text)
                        <a class="theme-btn-one mt-3" href="{{ $sectionButton }}">{{ $sectionTranslation->button_text }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                </div>
                <div class="col-lg-6 {{ $textLayout === 'image_start' ? 'order-lg-1' : 'order-lg-2' }}">
                    <figure class="image mb-0"><img class="w-100 rounded" src="{{ $splitImage }}" alt="{{ $sectionTitle }}" loading="lazy" decoding="async"></figure>
                </div>
            </div>
        @else
            @include('service::frontend.creovibe.sec-title', [
                'subtitle' => data_get($sectionTranslation, 'subtitle'),
                'title' => $sectionTitle,
                'titleId' => 'section-title-' . $section->id,
                'description' => data_get($sectionTranslation, 'description'),
            ])
            @if($sectionButton && $sectionTranslation?->button_text)
                <a class="theme-btn-one mt-3" href="{{ $sectionButton }}">{{ $sectionTranslation->button_text }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
            @endif
        @endif

        @if($sectionType === 'features' && is_array($features))
            @php
                $localizedFeatures = collect($features)->map(function ($feature) use ($presentation, $locale, $safeLink) {
                    $feature = is_array($feature) ? $feature : ['title' => (string) $feature];
                    return [
                        'title' => $presentation::localized($feature, $locale, 'title'),
                        'description' => $presentation::localized($feature, $locale, 'description'),
                        'step_title' => $presentation::localized($feature, $locale, 'step_title'),
                        'image_id' => is_scalar($feature['image_id'] ?? null) ? (string) $feature['image_id'] : '',
                        'image' => $safeLink($feature['image'] ?? null),
                    ];
                })->filter(fn ($feature) => $feature['title'] !== '' || $feature['description'] !== '')->values();
            @endphp
            @if($localizedFeatures->isNotEmpty())
                @if($featureLayout === 'steps')
                    <ol class="list-unstyled mt-4">
                        @foreach($localizedFeatures as $feature)
                            <li class="d-flex gap-3 align-items-start border-bottom py-3">
                                <div class="h4 mb-0 flex-shrink-0" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</div>
                                <div class="flex-grow-1">
                                    @include('service::frontend.creovibe.feature-item', ['feature' => $feature])
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="row g-3 mt-2">
                        @foreach($localizedFeatures as $feature)
                            <div class="col-md-6">
                                @include('service::frontend.creovibe.feature-item', ['feature' => $feature])
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        @endif

        @if($sectionVideo)
            <video class="w-100 mt-3" controls playsinline preload="none" @if($sectionImages->first())poster="{{ $sectionImages->first() }}"@endif src="{{ $sectionVideo->getUrl() }}"></video>
        @elseif($videoUrl)
            @if(preg_match('/\.(mp4|webm|ogg)$/i', parse_url($videoUrl, PHP_URL_PATH) ?? ''))
                <video class="w-100 mt-3" controls playsinline preload="none" @if($sectionImages->first())poster="{{ $sectionImages->first() }}"@endif src="{{ $videoUrl }}"></video>
            @else
                <p class="mt-3"><a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer">{{ $fa ? 'مشاهده ویدیو' : 'Watch video' }}</a></p>
            @endif
        @endif
        @foreach($sectionMedia->filter(fn ($media) => str_starts_with($media->mime_type, 'video/')) as $video)
            <video class="w-100 mt-3" controls playsinline preload="none" src="{{ $video->getUrl() }}"></video>
        @endforeach
        @include('service::frontend.creovibe.gallery', ['images' => $splitImage ? $sectionImages->reject(fn ($url) => $url === $splitImage)->values() : $sectionImages, 'imageAlt' => $sectionTitle ?: $pageTitle])
    </section>
@endif
