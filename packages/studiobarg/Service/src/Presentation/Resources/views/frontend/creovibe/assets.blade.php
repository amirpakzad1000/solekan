{{-- Shared Front v2 uses this stack before the template's main script. --}}
@push('creovibe-before-main-script')
    <script src="{{ asset('front/assets/js/custom-gsap.js') }}"></script>
@endpush
@push('styles')
    <style>
        @media (prefers-reduced-motion: reduce) {
            .page-title .bg-video video { display: none; }
        }
        [dir="rtl"] .service-button-one .fa-arrow-right,
        [dir="rtl"] .sidebar-service-list .fa-angle-right { transform: scaleX(-1); }
        /* Creovibe uses physical left padding; mirror it only on service FAQ in RTL. */
        [dir="rtl"] .service-creovibe-accordion .block {
            padding-inline-start: 30px;
            padding-inline-end: 9px;
        }
        .service-creovibe-accordion .acc-btn {
            gap: 12px;
            overflow-wrap: anywhere;
        }
        .service-creovibe-accordion .acc-btn .icon { flex-shrink: 0; }
        .service-creovibe-accordion .acc-btn:focus-visible { outline: 2px solid currentColor; outline-offset: -2px; }
        /* Apply Creovibe's sec-title arrow & RTL layout uniformly across all service detail sections. */
        .services-details .sec-title .title .arrow-shape {
            max-width: 356px;
            width: 100%;
            margin-top: 20px;
            margin-left: 0;
            margin-inline-start: 40px;
            margin-inline-end: 0;
        }
        [dir="rtl"] .services-details .sec-title .title .arrow-shape {
            transform: scaleX(-1);
        }
        @media (max-width: 1399.98px) {
            .services-details .sec-title .title .arrow-shape {
                max-width: 280px;
                margin-inline-start: 10px;
            }
        }
        @media (max-width: 1199.98px) {
            .services-details .sec-title .title .arrow-shape {
                display: none;
            }
        }
        .services-details .sec-title.service-sec-title--no-sub .text {
            margin-top: 0;
        }
        .services-details .sec-title .text p:last-child {
            margin-bottom: 0;
        }
        [dir="rtl"] .services-details .pricing-section .sec-title .text {
            margin-left: 0;
            margin-inline-start: 50px;
        }
        @media (max-width: 1599.98px) {
            [dir="rtl"] .services-details .pricing-section .sec-title .text {
                margin-inline-start: 0;
            }
        }
        .services-details .testimonial-section-four .sec-title {
            max-width: none;
        }
        .services-details .service-hero-section .sec-title {
            margin-bottom: 30px;
        }
        .services-details .service-hero-section .sec-title .title .arrow-shape {
            max-width: 220px;
        }
    </style>
@endpush
