@php
    $testimonials = $presentation::testimonials($settings, $locale);
    $testimonialCover = $section->hasMedia('section_image') ? $section->image_webp_url : null;
@endphp
@if($testimonials !== [])
    <section class="testimonial-section-four service-testimonials content mt-40 pt-0 pb-0" aria-labelledby="section-title-{{ $section->id }}">
        <div class="row align-items-center">
            @if($testimonialCover)
                <div class="col-xxl-3 col-xl-3">
                    <div class="testi-image-box">
                        <div class="image-box">
                            <div class="image"><img src="{{ $testimonialCover }}" alt="" loading="lazy" decoding="async"></div>
                            <div class="shape1"><img src="{{ asset('front/assets/images/icons/shape44.png') }}" alt="" loading="lazy" decoding="async"></div>
                        </div>
                    </div>
                </div>
            @endif
            <div class="{{ $testimonialCover ? 'col-xxl-9 col-xl-9' : 'col-12' }}">
                <div class="testi-outer {{ !$testimonialCover ? 'm-0' : '' }}">
                    <div class="quote-icon"><img src="{{ asset('front/assets/images/icons/quote-icon6.png') }}" alt="" loading="lazy" decoding="async"></div>
                    @include('service::frontend.creovibe.sec-title', [
                        'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'نظرات مشتریان' : 'Testimonials'),
                        'title' => $sectionTitle,
                        'titleId' => 'section-title-' . $section->id,
                        'description' => data_get($sectionTranslation, 'description'),
                    ])
                    <div class="testimonial-outer">
                        @if(count($testimonials) > 2)
                            <div class="swiper service-testimonial-slider p-0" data-service-testimonial-slider>
                                <div class="swiper-wrapper">
                                    @foreach($testimonials as $testimonial)
                                        <div class="swiper-slide">
                                            @include('service::frontend.creovibe.testimonial-card')
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="d-none gap-2 mt-3 justify-content-end" data-testimonial-controls>
                                <button type="button" class="theme-btn btn-style-one" data-testimonial-prev aria-label="{{ $fa ? 'نظر قبلی' : 'Previous testimonial' }}"><span class="btn-title">{{ $fa ? 'قبلی' : 'Previous' }}</span></button>
                                <button type="button" class="theme-btn btn-style-one" data-testimonial-next aria-label="{{ $fa ? 'نظر بعدی' : 'Next testimonial' }}"><span class="btn-title">{{ $fa ? 'بعدی' : 'Next' }}</span></button>
                            </div>
                        @else
                            {{-- Existing theme enables loop with two visible slides; avoid initializing it for 1–2 entries. --}}
                            <div class="row g-4">
                                @foreach($testimonials as $testimonial)
                                    <div class="{{ count($testimonials) === 1 ? 'col-12' : 'col-lg-6' }}">
                                        @include('service::frontend.creovibe.testimonial-card')
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

@once
    @push('styles')
        <style>
            .service-testimonials .testimonial-outer:before { max-width: 100%; }
            .service-testimonials .testi-image-box .image { height: auto; aspect-ratio: 1; }
            .service-testimonials .service-testimonial-slider:not(.swiper-initialized) .swiper-wrapper {
                display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 24px;
            }
            .service-testimonials .service-testimonial-slider:not(.swiper-initialized) .swiper-slide { min-width: 0; width: auto; }
            [dir="rtl"] .service-testimonials .testi-outer { margin-left: 0; margin-right: 20px; }
            .service-testimonials [data-testimonial-controls] .swiper-button-disabled { opacity: .5; cursor: default; }
        </style>
    @endpush
    @push('scripts')
        <script>
            (function () {
                function initServiceTestimonials() {
                    if (typeof window.Swiper !== 'function') return;
                    document.querySelectorAll('[data-service-testimonial-slider]').forEach(function (slider) {
                        if (slider.swiper) return;
                        var controls = slider.parentElement.querySelector('[data-testimonial-controls]');
                        if (!controls) return;
                        try {
                            new window.Swiper(slider, {
                                slidesPerView: 1,
                                spaceBetween: 24,
                                speed: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 450,
                                loop: false,
                                watchOverflow: true,
                                breakpoints: { 992: { slidesPerView: 2 } },
                                navigation: {
                                    prevEl: controls.querySelector('[data-testimonial-prev]'),
                                    nextEl: controls.querySelector('[data-testimonial-next]')
                                }
                            });
                            controls.classList.remove('d-none');
                            controls.classList.add('d-flex');
                        } catch (error) {
                            // Without initialization all quotes remain readable in the fallback grid.
                            console.warn('Service testimonials slider unavailable.', error);
                        }
                    });
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initServiceTestimonials, { once: true });
                } else {
                    initServiceTestimonials();
                }
            }());
        </script>
    @endpush
@endonce
@endif
