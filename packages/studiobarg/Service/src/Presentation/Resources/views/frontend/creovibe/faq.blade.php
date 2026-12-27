@php
    $presentation = \Studiobarg\Service\Presentation\Support\ServiceSectionPresentation::class;
    $questions = collect(is_array($faqs) ? $faqs : [])
        ->filter(fn ($faq) => is_array($faq))
        ->map(function ($faq) use ($locale, $presentation) {
            return [
                'q' => $presentation::localized($faq, $locale, 'q', 'question'),
                'a' => $presentation::localized($faq, $locale, 'a', 'answer'),
            ];
        })
        ->filter(fn ($faq) => is_string($faq['q']) && trim($faq['q']) !== '' && $faq['a'] !== '')->values();
@endphp
@if($questions->isNotEmpty())
    <section class="faq-content mt-5" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'سؤالات متداول' : 'FAQ'),
            'title' => $sectionTitle ?: ($fa ? 'سوالات متداول' : 'Frequently Asked Questions'),
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        <div class="accordion-home-two mt-40">
            <ul class="accordion-box denge-fade service-creovibe-accordion p-0">
                @foreach($questions as $question)
                    @php $faqId = 'service-faq-'.$section->id.'-'.$loop->index; @endphp
                    <li class="accordion block {{ $loop->first ? 'active-block' : '' }}">
                        <div class="acc-btn {{ $loop->first ? 'active' : '' }}" role="button" tabindex="0" id="{{ $faqId }}-trigger" aria-controls="{{ $faqId }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                            {{ $question['q'] }} <div class="icon fal fa-plus" aria-hidden="true"></div>
                        </div>
                        <div class="acc-content {{ $loop->first ? 'current' : '' }}" id="{{ $faqId }}" aria-labelledby="{{ $faqId }}-trigger">
                            <div class="content"><div class="text">{!! $renderContent($question['a']) !!}</div></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
