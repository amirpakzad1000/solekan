@if(!empty($aboutServices))
    @php
        // The five different card silhouettes are the original About template.
        $cards = [
            ['class' => 'seven', 'number' => 7, 'column' => 'col-xl-8'],
            ['class' => 'eight', 'number' => 8, 'column' => 'col-xl-4 col-lg-6'],
            ['class' => 'four', 'number' => 4, 'column' => 'col-xl-4 col-lg-6'],
            ['class' => 'three', 'number' => 3, 'column' => 'col-xl-4 col-lg-6'],
            ['class' => 'five', 'number' => 5, 'column' => 'col-xl-4 col-lg-6'],
        ];
    @endphp
    <section class="services-section-three denge-fade">
        <div class="container">
            <h2 class="visually-hidden">{{ __('front::messages.about_page.service_title') }}</h2>
            <div class="row g-24">
                @foreach($aboutServices as $service)
                    @php
                        $card = $cards[$loop->index];
                        $image = $service['image'] ?: ($loop->first ? ($pageVm->sectionImages['about_service_cover'] ?? null) : null) ?: asset('front/assets/images/resource/service'.$card['number'].'-1.jpg');
                        $icon = $service['icon'] ?: asset('front/assets/images/icons/service-icon'.$card['number'].'-1.png');
                    @endphp
                    <div class="{{ $card['column'] }}">
                        <article class="service-block-{{ $card['class'] }}{{ $loop->first ? ' denge-fade' : '' }}">
                            <div class="inner-block">
                                @if($card['class'] === 'three')
                                    <div class="image"><img src="{{ $image }}" alt="" loading="lazy" decoding="async"></div>
                                @else
                                    <div class="image-box"><div class="image"><img src="{{ $image }}" alt="" loading="lazy" decoding="async"></div></div>
                                @endif
                                <div class="icon"><img src="{{ $icon }}" alt="" loading="lazy"></div>
                                @if($card['class'] === 'seven')<div class="content">@endif
                                    <h3 class="h4 title"><a href="{{ $service['url'] }}">{{ $service['title'] }}</a></h3>
                                    @if($service['description'] !== '')
                                        <div class="text">{{ $service['description'] }}</div>
                                    @endif
                                @if($card['class'] === 'seven')</div>@endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
