@if(!empty($serviceTeamCards))
    <section class="team-section content mt-40 pt-0 pb-0" aria-labelledby="section-title-{{ $section->id }}">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => data_get($sectionTranslation, 'subtitle') ?: ($fa ? 'تیم متخصصان' : 'Our Team'),
            'title' => $sectionTitle,
            'titleId' => 'section-title-' . $section->id,
            'description' => data_get($sectionTranslation, 'description'),
        ])
        @php
            $socialIcons = ['linkedin' => 'fa-brands fa-linkedin-in', 'twitter' => 'fa-brands fa-twitter', 'github' => 'fa-brands fa-github', 'instagram' => 'fa-brands fa-instagram', 'website' => 'fa-solid fa-globe'];
        @endphp
        <div class="row">
            @foreach($serviceTeamCards as $member)
                <div class="col-xxl-3 col-lg-4 col-md-6">
                    <article class="team-block">
                        <div class="inner-block">
                            @if($member['image'])
                                <div class="image-box">
                                    <a href="{{ $member['url'] }}" aria-label="{{ $member['name'] }}">
                                        <img src="{{ $member['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                                        <img src="{{ $member['image'] }}" alt="{{ $member['name'] }}" loading="lazy" decoding="async">
                                    </a>
                                </div>
                            @endif
                            <div class="content-box flex-wrap gap-2">
                                <div class="info">
                                    <h3 class="h5 title"><a href="{{ $member['url'] }}">{{ $member['name'] }}</a></h3>
                                    @if($member['position'] !== '')<div class="designation">{{ $member['position'] }}</div>@endif
                                </div>
                                @if(!empty($member['social_links']))
                                    <ul class="social-icon flex-wrap">
                                        @foreach($socialIcons as $network => $icon)
                                            @if($social = $safeLink($member['social_links'][$network] ?? null))
                                                <li><a href="{{ $social }}" aria-label="{{ $member['name'].' — '.$network }}"><i class="{{ $icon }}" aria-hidden="true"></i></a></li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </section>
@endif
