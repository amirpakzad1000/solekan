@php
    $visiblePlans = $plans->filter(function ($plan) use ($locale) {
        $translation = $plan->translations->firstWhere('locale', $locale);
        return $plan->is_active && $translation && trim((string) $translation->title) !== '';
    });
@endphp
@if($visiblePlans->isNotEmpty())
    @push('styles')
        <style>
            /* The source theme assumes short USD amounts and 50px padding.
               Contain long prices and titles in the service detail column only. */
            .service-creovibe-pricing .pricing-block .inner-box {
                container-type: inline-size;
                padding-inline: clamp(20px, 3vw, 50px);
            }
            .service-creovibe-pricing .pricing-block .price {
                overflow-wrap: anywhere;
            }
            .service-creovibe-pricing .pricing-block .price .service-plan-amount {
                display: inline-block;
                max-inline-size: 100%;
                font-size: clamp(2rem, 3.5vw, 65px);
                overflow-wrap: anywhere;
            }
            .service-creovibe-pricing .pricing-block .price .service-plan-amount.is-long {
                font-size: clamp(1.35rem, 2.1vw, 40px);
            }
            @supports (font-size: 1cqi) {
                .service-creovibe-pricing .pricing-block .price .service-plan-amount {
                    font-size: clamp(1.75rem, 22cqi, 65px);
                }
                .service-creovibe-pricing .pricing-block .price .service-plan-amount.is-long {
                    font-size: clamp(1.25rem, 10cqi, 40px);
                }
            }
            .service-creovibe-pricing .pricing-block .price sup {
                white-space: nowrap;
            }
            .service-creovibe-pricing .pricing-block .price .service-plan-cycle {
                display: inline-block;
                white-space: nowrap;
            }
            .service-creovibe-pricing .pricing-block .tag {
                max-inline-size: 100%;
                padding-inline: clamp(12px, 5vw, 78px);
                overflow-wrap: anywhere;
            }
            @supports (font-size: 1cqi) {
                .service-creovibe-pricing .pricing-block .tag {
                    padding-inline: clamp(12px, 18cqi, 78px);
                }
            }
            .service-creovibe-pricing .pricing-block .list {
                text-align: start;
                padding-inline: 10px 0;
            }
            .service-creovibe-pricing .pricing-block .list li {
                overflow-wrap: anywhere;
            }
            .service-creovibe-pricing .pricing-block .list li img {
                padding-right: 0;
                padding-inline-end: 15px;
            }
            .service-creovibe-pricing .pricing-block .get-started:focus-visible {
                outline: 2px solid currentColor;
                outline-offset: -2px;
            }
        </style>
    @endpush
    @php
        // Inside a service detail the content column is narrower than the standalone Pricing page.
        // Set fullWidth to true when this same partial is placed after the detail section.
        $fullWidth = $fullWidth ?? false;
        $formatPrice = static fn ($amount) => rtrim(rtrim(number_format((float) $amount, 2, '.', ','), '0'), '.');
        $planCurrency = $fa ? 'تومان' : 'USD';
    @endphp
    <section class="pricing-section denge-fade service-creovibe-pricing {{ $fullWidth ? 'pt-100' : 'mt-40 pt-0 pb-0' }}" aria-labelledby="service-plans-title" id="service-plans">
        <div class="{{ $fullWidth ? 'container' : '' }}">
            @include('service::frontend.creovibe.sec-title', [
                'subtitle' => ($pricingSubtitle ?? '') ?: ($fa ? 'پلن‌های خدمات' : 'Pricing Plan'),
                'title' => ($pricingTitle ?? '') ?: ($fa ? 'تعرفه و پلن‌های خدمات' : 'Service Plans'),
                'titleId' => 'service-plans-title',
                'description' => $pricingDescription ?? null,
            ])
            <div class="row {{ $fullWidth ? '' : 'g-3' }}">
                @foreach($visiblePlans as $plan)
                    @php
                        $planTranslation = $plan->translations->firstWhere('locale', $locale);
                        $quoteOnly = $plan->is_contact_for_price || $plan->price === null || $plan->price < 0;
                        $hasDiscount = !$quoteOnly && $plan->discounted_price !== null && $plan->discounted_price >= 0 && $plan->discounted_price < $plan->price;
                        $finalPrice = $hasDiscount ? $plan->discounted_price : $plan->price;
                        $amount = $quoteOnly ? '' : $formatPrice($finalPrice);
                        $planContactUrl = route('pages.contact', [
                            'locale' => $locale,
                            'service_id' => $plan->service_id,
                            'plan_id' => $plan->id,
                        ]);
                        $billingCycle = match($plan->billing_cycle) {
                            'monthly' => $fa ? 'ماهانه' : 'month',
                            'yearly' => $fa ? 'سالانه' : 'year',
                            'one_time' => $fa ? 'یک‌بار' : 'one-time',
                            'project' => $fa ? 'هر پروژه' : 'project',
                            default => '',
                        };
                        $planFeatures = is_array($planTranslation?->features) ? $planTranslation->features : [];
                    @endphp
                    <div class="{{ $fullWidth ? 'col-xl-4 col-lg-6' : 'col-xxl-6 col-12' }}">
                        <article class="pricing-block denge-fade {{ $plan->is_recommended ? 'style-2' : '' }}">
                            @if($plan->is_recommended)
                                <div class="h5 recommend">{{ $fa ? 'پیشنهاد ما' : 'Recommended' }}</div>
                            @endif
                            <div class="inner-box {{ $plan->is_recommended ? 'active' : '' }}">
                                @if($hasDiscount)
                                    <div class="mb-2"><del><bdi>{{ $formatPrice($plan->price) }}</bdi> {{ $planCurrency }}</del></div>
                                @endif
                                <div class="price">
                                    @if($quoteOnly)
                                        <strong class="h4 mb-0">{{ $fa ? 'استعلام قیمت' : 'Contact for price' }}</strong>
                                    @else
                                        @if($fa)
                                            <span dir="ltr" class="service-plan-amount {{ strlen($amount) > 7 ? 'is-long' : '' }}">{{ $amount }}</span><sup>{{ $planCurrency }}</sup>
                                        @else
                                            <sup>$</sup><span dir="ltr" class="service-plan-amount {{ strlen($amount) > 7 ? 'is-long' : '' }}">{{ $amount }}</span><span class="visually-hidden"> USD</span>
                                        @endif
                                        @if($billingCycle)
                                            <small class="service-plan-cycle">/ {{ $billingCycle }}</small>
                                        @endif
                                    @endif
                                </div>
                                <h3 class="tag">{{ $planTranslation->title }}</h3>
                                @if($planTranslation->description)
                                    <div class="text mb-3">{!! $renderContent($planTranslation->description) !!}</div>
                                @endif
                                @if($planFeatures !== [])
                                    <ul class="list">
                                        @foreach($planFeatures as $feature)
                                            @php
                                                $label = is_array($feature) ? ($feature['title'] ?? $feature['name'] ?? $feature['key'] ?? '') : $feature;
                                                $value = is_array($feature) ? ($feature['value'] ?? null) : null;
                                                $label = is_scalar($label) ? trim((string) $label) : '';
                                                $value = is_bool($value) ? ($value ? '1' : '0') : (is_scalar($value) ? trim((string) $value) : '');
                                            @endphp
                                            @continue($label === '' && $value === '')
                                            <li><img src="{{ asset('front/assets/images/icons/check1.png') }}" alt="" loading="lazy" decoding="async"> {{ $label }}@if($value !== ''){{ $label !== '' ? ' — ' : '' }}{{ $value }}@endif</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <a href="{{ $planContactUrl }}" class="get-started" aria-label="{{ ($planTranslation->button_text ?: ($fa ? 'درخواست این پلن' : 'Get Started')) . ' — ' . $planTranslation->title }}">{{ $planTranslation->button_text ?: ($fa ? 'درخواست این پلن' : 'Get Started') }}</a>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
