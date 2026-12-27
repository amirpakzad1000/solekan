@if(isset($sectionRelatedServices) && $sectionRelatedServices->isNotEmpty())
    <section class="content mt-40" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'خدمات مرتبط' : 'Related Services'),
            'title' => $sectionTitle,
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        <div class="row g-3 mt-2">
            @foreach($sectionRelatedServices as $related)
                @php
                    $relatedTranslation = $related->translations->firstWhere('locale', $locale);
                    $relatedTitle = $relatedTranslation?->title;
                @endphp
                @if(is_string($relatedTitle) && trim($relatedTitle) !== '')
                    <div class="col-md-6 col-xl-4">
                        <article class="border rounded p-3 h-100">
                            <h3 class="h5 mb-2"><a href="{{ $related->path() }}">{{ $relatedTitle }}</a></h3>
                            @if($relatedTranslation?->short_description)
                                <p class="text">{{ $relatedTranslation->short_description }}</p>
                            @endif
                            <a class="service-button-one" href="{{ $related->path() }}" aria-label="{{ ($fa ? 'مشاهده خدمت' : 'View service').' — '.$relatedTitle }}">{{ $fa ? 'مشاهده خدمت' : 'View service' }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                        </article>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
