@if(!empty($cards))
    <section class="content mt-40" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'نمونه‌کارهای مرتبط' : 'Related Portfolio'),
            'title' => $sectionTitle ?: ($fa ? 'نمونه‌کارهای مرتبط' : 'Related Portfolio'),
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        <div class="row g-3 mt-2">
            @foreach($cards as $card)
                <div class="col-md-6 col-xl-4">
                    @if($card['image'])
                        <article class="project-block">
                            <div class="inner-block mb-0">
                                <div class="image">
                                    <a href="{{ $card['url'] }}" aria-label="{{ $card['title'] }}">
                                        {{-- Creovibe's two-image hover treatment, reusing the actual project photo. --}}
                                        <img src="{{ $card['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                                        <img src="{{ $card['image'] }}" alt="{{ $card['title'] }}" loading="lazy" decoding="async">
                                    </a>
                                </div>
                                <div class="content bg-dark bg-opacity-75">
                                    <h3 class="h5 title"><a href="{{ $card['url'] }}">{{ $card['title'] }}</a></h3>
                                </div>
                            </div>
                        </article>
                    @else
                        <article class="border rounded p-3 h-100">
                            <h3 class="h5 mb-2"><a href="{{ $card['url'] }}">{{ $card['title'] }}</a></h3>
                            <a class="service-button-one" href="{{ $card['url'] }}">{{ $fa ? 'مشاهده نمونه‌کار' : 'View project' }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                        </article>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
