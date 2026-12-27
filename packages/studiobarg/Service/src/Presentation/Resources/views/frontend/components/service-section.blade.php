@props(['section', 'alternate' => false])

@if($section->type === 'faq')
    @include('service::frontend.sections.faq', ['section' => $section])
@elseif($section->type === 'features')
    @include('service::frontend.sections.features', ['section' => $section, 'alternate' => $alternate])
@else
<section class="section-padding {{ $alternate ? 'bg-light' : '' }}">
    <div class="container">
        <div class="row align-items-center {{ $alternate ? 'flex-row-reverse' : '' }}">
            <div class="col-lg-6 mb-3 mb-lg-0">
                @if($section->hasMedia('section_image'))
                    <div class="section-image">
                        <x-media-image
                            :model="$section"
                            collection="section_image"
                            conversion="public"
                            alt="{{ e($section->title ?? 'Service Section') }}"
                            loading="lazy"
                            decoding="async"
                            class="img-fluid rounded shadow-sm"
                        />
                    </div>
                @elseif($section->image_url)
                    <div class="section-image">
                        <x-media-image
                            :src="$section->image_url"
                            alt="{{ e($section->title ?? 'Service Section') }}"
                            loading="lazy"
                            decoding="async"
                            class="img-fluid rounded shadow-sm"
                        />
                    </div>
                @endif
            </div>
            <div class="col-lg-6">
                <div class="section-content">
                    @if($section->title)
                        <h2 class="section-title wow fadeInUp" data-wow-delay=".3s">
                            {{ e($section->title) }}
                        </h2>
                    @endif

                    @if($section->content)
                        <div class="content wow fadeInUp" data-wow-delay=".5s">
                            {!! $section->content !!}
                        </div>
                    @elseif($section->description)
                        <div class="content wow fadeInUp" data-wow-delay=".5s">
                            {!! nl2br(e($section->description)) !!}
                        </div>
                    @endif

                    @if($section->type === 'video' && ($section->getFirstMediaUrl('section_video') || $section->video_url))
                        @php
                            $videoSrc = $section->getFirstMediaUrl('section_video') ?: $section->video_url;
                        @endphp
                        <div class="video-wrapper mt-4 wow fadeInUp" data-wow-delay=".7s">
                            @if($section->getFirstMediaUrl('section_video'))
                                <video controls class="w-100 rounded shadow-sm" poster="{{ $section->image_url ?? '' }}">
                                    <source src="{{ e($videoSrc) }}" type="{{ $section->getFirstMedia('section_video')?->mime_type ?? 'video/mp4' }}">
                                    مرورگر شما از پخش ویدیو پشتیبانی نمی‌کند.
                                </video>
                            @else
                                <div class="video-container">
                                    <iframe
                                            src="{{ e($videoSrc) }}"
                                            frameborder="0"
                                            allowfullscreen
                                            loading="lazy"
                                    ></iframe>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endif
