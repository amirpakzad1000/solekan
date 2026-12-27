@if(!empty($aboutTeam))
    <section class="team-section">
        <div class="container">
            <div class="sec-title-h2 text-center">
                <div class="sub-title denge-words">{{ $fa ? 'تیم ما' : 'Our Team' }}</div>
                <h2 class="title text-reveal-anim">{{ $fa ? 'با اعضای تیم استودیو بارگ آشنا شوید' : 'Meet the StudioBarg team' }}</h2>
            </div>
            <div class="row">
                @foreach($aboutTeam as $member)
                    @php
                        $imagePath = (string) parse_url($member->cardImageUrl, PHP_URL_PATH);
                        $hasPhoto = $member->cardImageUrl && !str_contains($imagePath, '/front/assets/img/team/') && !str_starts_with($imagePath, 'front/assets/img/team/');
                        $socialIcons = ['linkedin' => 'linkedin-in', 'twitter' => 'twitter', 'x' => 'x-twitter', 'instagram' => 'instagram', 'github' => 'github', 'facebook' => 'facebook-f', 'telegram' => 'telegram', 'behance' => 'behance', 'dribbble' => 'dribbble'];
                    @endphp
                    <div class="col-xxl-3 col-lg-4 col-md-6">
                        <article class="team-block">
                            <div class="inner-block">
                                <div class="image-box">
                                    <a href="{{ $member->url }}" aria-label="{{ $member->name }}">
                                        @if($hasPhoto)
                                            <img src="{{ $member->cardImageUrl }}" alt="{{ $member->name }}" loading="lazy" decoding="async">
                                            <img src="{{ $member->cardImageUrl }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                                        @else
                                            <span class="team-placeholder" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                                        @endif
                                    </a>
                                </div>
                                <div class="content-box">
                                    <div class="info">
                                        <h3 class="h5 title"><a href="{{ $member->url }}">{{ $member->name }}</a></h3>
                                        @if($member->position || $member->departmentLabel)
                                            <div class="designation">{{ $member->position ?: $member->departmentLabel }}</div>
                                        @endif
                                    </div>
                                    <ul class="social-icon">
                                        @foreach($member->socialLinks as $network => $url)
                                            @if(isset($socialIcons[$network]) && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))
                                                <li><a href="{{ $url }}" aria-label="{{ $member->name }} — {{ $network }}"><i class="fa-brands fa-{{ $socialIcons[$network] }}" aria-hidden="true"></i></a></li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            @if(\Illuminate\Support\Facades\Route::has('team.index'))
                <div class="text-center mt-4">
                    <a href="{{ route('team.index', ['locale' => $locale]) }}" class="theme-btn-one">{{ $fa ? 'مشاهده همه اعضای تیم' : 'Meet the whole team' }} <i class="fa-light fa-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            @endif
        </div>
    </section>
@endif
