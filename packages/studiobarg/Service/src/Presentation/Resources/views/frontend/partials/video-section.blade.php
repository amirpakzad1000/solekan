@php
    // Find the first video-type section for this service
    $videoSection = $service->sections->firstWhere('type', 'video');
    $videoTrans = $videoSection ? $videoSection->getTranslation(app()->getLocale()) : null;
    $videoUrl = $videoSection->video_url ?? null;
    $videoThumb = $videoSection ? ($videoSection->getFirstMediaUrl('section_image', 'large') ?: $videoSection->getFirstMediaUrl('section_image')) : null;
@endphp

@if($videoSection && $videoUrl)
<!-- Video Section (Dynamic from service video-type section) -->
<section class="service-video-section fix section-padding">
    <div class="container">
        <div class="service-video-wrapper">
            <div class="row align-items-center">
                <div class="col-lg-7 wow fadeInUp" data-wow-delay=".3s">
                    <div class="service-video-image">
                        @if($videoSection->hasMedia('section_image'))
                            <x-media-image
                                :model="$videoSection"
                                collection="section_image"
                                conversion="public"
                                alt="{{ e($videoTrans->title ?? '') }}"
                                loading="lazy"
                                decoding="async"
                            />
                        @else
                            <x-media-image
                                :src="$videoThumb ?: asset('front/assets/img/service/service-video.jpg')"
                                alt="{{ e($videoTrans->title ?? '') }}"
                                loading="lazy"
                                decoding="async"
                            />
                        @endif
                        <div class="video-box">
                            <a href="{{ e($videoUrl) }}" class="video-buttton ripple video-popup">
                                <i class="fas fa-play"></i>
                            </a>
                        </div>
                        <ul class="experience-text wow fadeInUp" data-wow-delay=".6s">
                            <li>@lang('service::front.video_experience')</li>
                            <li><i class="fas fa-star"></i></li>
                            <li>@lang('service::front.video_award')</li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="content">
                        @if($videoTrans && $videoTrans->title)
                            <div class="section-title mb-0">
                                <h2 class="wow fadeInUp" data-wow-delay=".3s">{{ e($videoTrans->title) }}</h2>
                            </div>
                        @endif
                        @if($videoTrans && $videoTrans->description)
                            <div class="mt-3 wow fadeInUp" data-wow-delay=".5s">
                                {!! $videoTrans->description !!}
                            </div>
                        @endif
                        <div class="icon-items wow fadeInUp" data-wow-delay=".3s">
                            <h5>
                                <i class="fas fa-check-circle"></i>
                                @lang('service::front.video_feature_1_title')
                            </h5>
                            <p>@lang('service::front.video_feature_1_desc')</p>
                        </div>
                        <div class="icon-items wow fadeInUp" data-wow-delay=".5s">
                            <h5>
                                <i class="fas fa-check-circle"></i>
                                @lang('service::front.video_feature_2_title')
                            </h5>
                            <p>@lang('service::front.video_feature_2_desc')</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
