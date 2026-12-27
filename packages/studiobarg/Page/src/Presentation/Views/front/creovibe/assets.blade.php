@push('creovibe-before-main-script')
    <script src="{{ asset('front/assets/js/custom-gsap.js') }}"></script>
@endpush
@push('styles')
    <style>
        .page-title .page-hero-image { width:100%;height:100%;object-fit:cover; }
        .page-creovibe-about .about-section-three .content-column .inner-column .content-box.no-counter { margin:0;padding:0;border:0; }
        .page-creovibe-about .page-copy, .page-creovibe-contact .page-copy { white-space:pre-line; }
        .page-creovibe-about .team-placeholder { display:grid;place-items:center;min-height:250px;height:100%;background:#181818;color:#999;font-size:3rem; }
        .page-creovibe-about .team-block .social-icon a:focus-visible,
        .page-creovibe-contact .acc-btn:focus-visible { outline:2px solid currentColor;outline-offset:3px; }
        .page-creovibe-contact .contact-details__info .icon { flex-shrink:0; }
        .page-creovibe-contact .accordion-box .acc-btn { text-align:start !important;gap:12px; }
        .page-creovibe-contact .accordion-box .acc-btn .icon { flex-shrink:0; }
        .page-creovibe-contact .selection-summary { overflow-wrap:anywhere; }
        .page-creovibe-contact .selection-summary a { text-decoration:underline; }
        .page-creovibe-contact .map-section iframe { display:block;width:100%;height:450px;border:0; }
        [dir="rtl"] .page-creovibe-contact .contact-details__info li .text { margin-left:0;margin-right:30px; }
        [dir="rtl"] .page-creovibe-contact .accordion-box .block { padding:9px 30px 9px 9px; }
        @media(min-width:1200px) { [dir="rtl"] .page-creovibe-about .offset-xl-1 { margin-left:0;margin-right:8.333333%; } }
        @media(max-width:575.98px) { [dir="rtl"] .page-creovibe-contact .contact-details__info li .text { margin:10px 0 0; } }
        @media(prefers-reduced-motion:reduce) { .page-title .bg-video video { display:none; } }
    </style>
@endpush
