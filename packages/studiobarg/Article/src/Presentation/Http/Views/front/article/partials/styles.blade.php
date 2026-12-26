{{-- Only adaptations needed for actual article data, RTL, pagination and the shared Comments module.
     Creovibe style.css remains the source of the section/card/sidebar design. --}}
@once
    @push('styles')
        <style>
            [dir="rtl"] .article-page-title .page-breadcrumb li { margin: 0 0 0 12px; padding: 0 0 0 13px; }
            [dir="rtl"] .article-page-title .page-breadcrumb li:last-child { margin: 0; padding: 0; }
            [dir="rtl"] .article-page-title .page-breadcrumb li:after { right: auto; left: -6px; transform: rotate(180deg); }
            .article-grid-card .image { aspect-ratio: 1.5; background: rgba(var(--theme-color-white-rgb), .05); }
            .article-grid-card .image > a { display: block; height: 100%; }
            .article-grid-card .image img { object-fit: cover; }
            .article-grid-card .title { overflow-wrap: anywhere; }
            .article-image-placeholder { display: grid; place-items: center; height: 100%; font-size: 2.5rem; color: rgba(var(--theme-color-white-rgb), .4); }
            .article-pagination .pagination { justify-content: center; flex-wrap: wrap; gap: 6px; }
            .article-pagination .page-link { color: var(--headings-color); background: rgba(var(--theme-color-white-rgb), .05); border: 1px solid rgba(var(--theme-color-white-rgb), .12); border-radius: 8px !important; }
            .article-pagination .page-item.active .page-link, .article-pagination .page-link:hover { color: var(--theme-color1-text-color); background: var(--theme-color1); border-color: var(--theme-color1); }
            .article-pagination .page-item.disabled .page-link { opacity: .5; pointer-events: none; }
            .article-detail-view .article-detail-meta { flex-wrap: wrap; gap: 8px 18px; }
            .article-detail-view .article-detail-meta li + li { margin-inline: 0; }
            .article-detail-view .article-detail-meta li i { color: var(--theme-color1); margin-inline-end: 5px; }
            .article-detail-view .blog-details__tags { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
            .article-detail-view .blog-details__tags a + a { margin-inline: 0; }
            .article-detail-view .blog-details__social-list { flex-wrap: wrap; }
            .article-detail-view .article-body-content { line-height: 1.9; font-size: 1.05rem; overflow-wrap: anywhere; min-width: 0; }
            .article-detail-view .article-body-content img { max-width: 100%; height: auto; border-radius: 8px; margin: 1rem 0; }
            .article-detail-view .article-body-content p { margin-bottom: 1.25rem; }
            .article-detail-view .article-body-content blockquote { border-inline-start: 4px solid var(--theme-color1); padding: 1rem 1.5rem; margin: 1.5rem 0; background: rgba(var(--theme-color-white-rgb), .05); }
            .article-detail-view .article-body-content h2, .article-detail-view .article-body-content h3, .article-detail-view .article-body-content h4 { margin-top: 1.5rem; margin-bottom: .75rem; }
            .article-detail-view .article-body-content pre { max-width: 100%; overflow-x: auto; }
            .article-detail-view .article-body-content iframe { max-width: 100%; }
            .article-detail-view .article-faq { padding: 16px 20px; border: 1px solid rgba(var(--theme-color-white-rgb), .12); border-radius: 10px; }
            .article-detail-view .article-faq summary { cursor: pointer; font-weight: 600; color: var(--headings-color); }
            .article-detail-view .article-faq p { margin: 12px 0 0; }
            /* Retain the Comments components' original form actions, rating JS, CSRF and replies. */
            .article-comments .article-rating-card { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; padding: 16px; border: 1px solid rgba(var(--theme-color-white-rgb), .12); border-radius: 10px; }
            .article-comments .article-rating-star-display { color: rgba(var(--theme-color-white-rgb), .3); font-size: 1.25rem; }
            .article-comments .article-rating-star-display.filled { color: #fbbf24; }
            .article-comments .article-rating-avg { font-weight: 600; color: var(--headings-color); }
            .article-comments .comments-item-list { margin: 0; padding: 0; list-style: none; }
            .article-comments .single-comment-item { display: flex; align-items: flex-start; gap: 20px; padding-bottom: 30px; margin-bottom: 30px; border-bottom: 1px solid rgba(var(--theme-color-white-rgb), .1); }
            .article-comments .author-img { flex: 0 0 76px; }
            .article-comments .comment-avatar { display: grid; place-items: center; width: 76px; height: 76px; border-radius: 50%; background: rgba(var(--theme-color-white-rgb), .08); color: var(--headings-color); font-size: 1.5rem; font-weight: 600; }
            .article-comments .author-info-comment { flex: 1; min-width: 0; overflow-wrap: anywhere; }
            .article-comments .comment-actions { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0; }
            .article-comments .comment-reply-btn, .article-comments .comment-vote-btn { border-radius: 8px; padding: 5px 12px; background: rgba(var(--theme-color-white-rgb), .06); color: var(--headings-color); border: 1px solid rgba(var(--theme-color-white-rgb), .12); }
            .article-comments .comment-reply-btn:hover, .article-comments .comment-vote-btn:hover { color: var(--theme-color1-text-color); background: var(--theme-color1); }
            .article-comments .nested-replies { margin-inline-start: clamp(8px, 2vw, 24px); border-inline-start: 1px solid rgba(var(--theme-color-white-rgb), .12); padding-inline-start: 10px; }
            .article-comments .comment-form .form-control { color: var(--headings-color); background: rgba(var(--theme-color-white-rgb), .05); border: 1px solid rgba(var(--theme-color-white-rgb), .12); border-radius: 10px; }
            .article-comments .comment-form .form-control::placeholder { color: rgba(var(--theme-color-white-rgb), .6); }
            .article-comments .comment-form .form-control:focus { border-color: var(--theme-color1); }
            .article-comments .comment-form-actions button[type=submit] { color: var(--theme-color1-text-color); background: var(--theme-color1); border: 0; padding: 12px 26px; border-radius: 8px; }
            .article-comments .comment-form-actions button[type=submit]:hover { filter: brightness(.9); }
            .article-comments .collapse > .card { background: rgba(var(--theme-color-white-rgb), .04) !important; color: inherit; }
            .article-comments .comment-form-wrap > p.text-muted { color: rgba(var(--theme-color-white-rgb), .7) !important; }
            .article-detail-view .sidebar__post-image img { aspect-ratio: 1; object-fit: cover; }
            [dir="rtl"] .article-detail-view .blog-details__date { right: auto; left: 0; border-radius: 0 10px 0 10px; }
            [dir="rtl"] .article-detail-view .sidebar__search-form input[type=search] { padding-inline: 30px 80px; }
            [dir="rtl"] .article-detail-view .sidebar__search-form button[type=submit] { right: auto; left: 0; justify-content: center; }
            [dir="rtl"] .article-detail-view .sidebar__category-list li a span { right: auto; left: 20px; }
            [dir="rtl"] .article-detail-view .sidebar__post-content { margin-inline-start: 15px; margin-inline-end: 0; }
            @media(max-width: 767px) {
                .article-comments .single-comment-item { flex-direction: column; gap: 12px; }
                .article-comments .author-img { flex: none; }
                .article-comments .nested-replies { margin-inline-start: 6px; padding-inline-start: 6px; }
            }
            @media(prefers-reduced-motion: reduce) {
                .article-page-title .bg-video video { display: none; }
                .article-grid-card .image img { transition: none !important; }
            }
            /* Article reading enhancements use the existing Creovibe palette. */
            .article-reading-progress { position: fixed; inset: 0 0 auto; z-index: 9999; width: 100%; height: 3px; border: 0; appearance: none; background: transparent; color: var(--theme-color1); pointer-events: none; }
            .article-reading-progress::-webkit-progress-bar { background: transparent; }
            .article-reading-progress::-webkit-progress-value { background: var(--theme-color1); }
            .article-reading-progress::-moz-progress-bar { background: var(--theme-color1); }
            .article-reading-progress[hidden] { display: none; }
            .article-detail-view .article-toc { margin: 20px 0 24px; padding: 18px 22px; background: rgba(var(--theme-color-white-rgb), .04); border: 1px solid rgba(var(--theme-color-white-rgb), .12); border-radius: 12px; }
            .article-detail-view .article-toc summary { cursor: pointer; font-weight: 600; color: var(--headings-color); }
            .article-detail-view .article-toc summary i { margin-inline-end: 8px; color: var(--theme-color1); }
            .article-detail-view .article-toc nav { margin-top: 12px; max-height: 24rem; overflow-y: auto; }
            .article-detail-view .article-toc li { padding: 5px 0; overflow-wrap: anywhere; }
            .article-detail-view .article-toc-level-3 { padding-inline-start: 16px !important; }
            .article-detail-view .article-toc-level-4 { padding-inline-start: 32px !important; }
            .article-detail-view .article-toc a:hover, .article-detail-view .article-toc a:focus-visible { color: var(--theme-color1); text-decoration: underline; }
            .article-detail-view .article-body-content [id] { scroll-margin-top: 120px; }
            .article-detail-view .article-updated-date { font-size: .9rem; margin-bottom: 12px; }
            .article-detail-view .article-author-card { display: flex; align-items: flex-start; gap: 20px; padding: 22px; background: rgba(var(--theme-color-white-rgb), .04); border: 1px solid rgba(var(--theme-color-white-rgb), .12); border-radius: 12px; }
            .article-detail-view .article-author-card > div { min-width: 0; overflow-wrap: anywhere; }
            .article-detail-view .article-author-avatar { flex: 0 0 76px; width: 76px; height: 76px; object-fit: cover; border-radius: 50%; }
            .article-detail-view .article-author-placeholder { display: grid; place-items: center; background: rgba(var(--theme-color-white-rgb), .08); font-size: 1.8rem; color: var(--headings-color); }
            .article-detail-view .article-navigation > div { min-width: 0; flex: 1 1 0; overflow-wrap: anywhere; }
            .article-detail-view .article-navigation-label { display: block; font-size: 14px; font-weight: 400; color: var(--theme-color1); margin-bottom: 5px; }
            .article-grid-card .article-archive-link { color: inherit; }
            .article-grid-card .article-archive-link:hover { color: var(--theme-color1); }
            @media (max-width: 575px) {
                .article-detail-view .article-author-card { gap: 12px; padding: 16px; }
                .article-detail-view .article-navigation { flex-direction: column; }
                .article-detail-view .article-navigation > div { width: 100%; }
            }
        </style>
    @endpush
@endonce
