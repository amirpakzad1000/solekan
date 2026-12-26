{{-- Only controller-supplied public links. No database or URL resolution in Blade. --}}
@if(!empty($links))
    <section class="content mt-40 related-content-links" aria-labelledby="{{ $headingId }}">
        <div class="sec-title">
            <h2 class="h3 title" id="{{ $headingId }}">{{ $heading }}</h2>
        </div>
        @include('Common::partials.related-content-list', ['links' => $links])
    </section>
@endif
