@php
    // Keep editable FAQ items and the existing site's translated fallback when none are configured.
    $faqs = $pageVm->faqs;
    if (empty($faqs)) {
        for ($i = 1; $i <= 7; $i++) {
            $questionKey = "front::messages.contact_page.faq_{$i}_q";
            $answerKey = "front::messages.contact_page.faq_{$i}_a";
            if (\Illuminate\Support\Facades\Lang::has($questionKey) && \Illuminate\Support\Facades\Lang::has($answerKey)) {
                $faqs[] = ['question' => __($questionKey), 'answer' => __($answerKey)];
            }
        }
    }
@endphp

@if(!empty($faqs))
    <section class="faqs-section denge-fade">
        <div class="container">
            <div class="sec-title-h2 text-center">
                <div class="sub-title denge-words">{{ __('front::messages.contact_page.faq_label') }}</div>
                <h2 class="title text-reveal-anim">{{ __('front::messages.contact_page.faq_title') }}</h2>
            </div>
            <div class="row">
                <div class="col-xl-10 mx-auto">
                    <div class="accordion-home-two">
                        <ul class="accordion-box denge-fade" data-page-faq>
                            @foreach($faqs as $faq)
                                @php $faqId = 'contact-faq-' . $loop->iteration; @endphp
                                <li class="accordion block{{ $loop->first ? ' active-block' : '' }}">
                                    <button type="button" class="acc-btn w-100 text-start{{ $loop->first ? ' active' : '' }}" id="{{ $faqId }}-trigger"
                                            aria-controls="{{ $faqId }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                                        <span>{{ $faq['question'] }}</span><span class="icon fal fa-plus" aria-hidden="true"></span>
                                    </button>
                                    <div class="acc-content{{ $loop->first ? ' current' : '' }}" id="{{ $faqId }}" role="region" aria-labelledby="{{ $faqId }}-trigger">
                                        <div class="content"><div class="text page-copy">{{ $faq['answer'] }}</div></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @push('scripts')
        <script>
            (() => {
                const faq = document.querySelector('[data-page-faq]');
                if (!faq) return;
                const sync = () => faq.querySelectorAll('.acc-btn').forEach(button => {
                    button.setAttribute('aria-expanded', button.classList.contains('active') ? 'true' : 'false');
                });
                sync();
                new MutationObserver(sync).observe(faq, {subtree: true, attributes: true, attributeFilter: ['class']});
            })();
        </script>
    @endpush
@endif
