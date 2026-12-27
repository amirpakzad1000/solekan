@php
    $statistics = $presentation::statistics($settings, $locale, $statisticCounts ?? []);
@endphp
@if($statistics !== [])
    <section class="content mt-40" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'آمار و شاخص‌ها' : 'Statistics'),
            'title' => $sectionTitle,
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        <div class="row g-3 mt-2">
            @foreach($statistics as $statistic)
                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="border rounded h-100 p-4 text-break">
                        <p class="h2 mb-2"><bdi>{{ $statistic['value'] }}</bdi></p>
                        <h3 class="h5 mb-2">{{ $statistic['label'] }}</h3>
                        @if($statistic['description'] !== '')
                            <p class="text mb-0">{{ $statistic['description'] }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
