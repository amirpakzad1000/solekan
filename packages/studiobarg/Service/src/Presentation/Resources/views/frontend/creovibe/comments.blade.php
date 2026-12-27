@if(is_array($serviceComments ?? null))
    @php
        $allowServiceReplies = auth()->check() || (bool) config('comments.guest_comments', false);
        $commentsPage = (int) ($serviceComments['current_page'] ?? 1);
        $commentsLastPage = (int) ($serviceComments['last_page'] ?? 1);
    @endphp
    <section class="content mt-40" id="service-comments" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'نظرات کاربران' : 'Comments'),
            'title' => $sectionTitle,
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        @include('comments::components.creovibe.comment-list', [
            'commentsData' => $serviceComments,
            'type' => 'service',
            'targetId' => (string) $service->id,
            'locale' => $locale,
            'allowReplies' => $allowServiceReplies,
        ])
        @if($commentsLastPage > 1)
            <nav class="d-flex flex-wrap gap-3 mt-3 align-items-center" aria-label="{{ $fa ? 'صفحه‌بندی نظرات' : 'Comments pagination' }}">
                @if($commentsPage > 1)
                    <a class="service-button-one" href="{{ request()->fullUrlWithQuery(['service_comments_page' => $commentsPage - 1]) }}#service-comments">{{ $fa ? 'صفحه قبل' : 'Previous' }}</a>
                @endif
                <span>{{ $commentsPage }} / {{ $commentsLastPage }}</span>
                @if($commentsPage < $commentsLastPage)
                    <a class="service-button-one" href="{{ request()->fullUrlWithQuery(['service_comments_page' => $commentsPage + 1]) }}#service-comments">{{ $fa ? 'صفحه بعد' : 'Next' }}</a>
                @endif
            </nav>
        @endif
        @if($allowServiceReplies)
            @include('comments::components.creovibe.comment-form', [
                'type' => 'service',
                'targetId' => (string) $service->id,
                'parentId' => null,
            ])
        @else
            <p class="text mt-3">{{ $fa ? 'برای ثبت نظر وارد حساب کاربری خود شوید.' : 'Sign in to leave a comment.' }}</p>
        @endif
    </section>
@endif
