@extends(config('team.presentation.front_layout', 'team::layouts.standalone'))

@section('creovibe-home', '1')

@push('head')
    @if(isset($seoHead) && $seoHead->html !== '')
        {!! $seoHead->html !!}
    @endif
@endpush

@section('content')
    @php
        $skills = collect($member->skills)->sortBy('sortOrder')->values();
        $experiences = collect($member->experiences)->sortBy('sortOrder')->values();
        $hasSkills = $skills->isNotEmpty() || filled($member->skillsHeading) || filled($member->skillsSummary);
        $hasExpertise = $hasSkills || $experiences->isNotEmpty();
        $phoneHref = $member->phone ? preg_replace('/[^0-9+]/', '', $member->phone) : null;
        $website = $member->socialLinks['website'] ?? null;
        if (!is_string($website)
            || !in_array(strtolower((string) parse_url($website, PHP_URL_SCHEME)), ['http', 'https'], true)
            || !parse_url($website, PHP_URL_HOST)) {
            $website = null;
        }
        $biography = \Studiobarg\Team\Presentation\Support\TeamBiographyHtml::render($member->biography);
    @endphp

    @include('team::front.partials._page-title', [
        'pageTitle' => $member->name,
        'breadcrumbs' => [
            ['label' => __('team::team.details.breadcrumb_team'), 'url' => route('team.index', ['locale' => $locale])],
            ['label' => $member->name],
        ],
    ])

    <section class="team-details pt-120 team-creovibe">
        <div class="container pb-60">
            <div class="team-details__top pb-70">
                <div class="row">
                    <div class="col-xl-5 col-lg-6">
                        <div class="team-details__top-left">
                            <div class="team-details__top-img">
                                @if(filled($member->portraitImageUrl))
                                    <img src="{{ $member->portraitImageUrl }}" alt="{{ $member->name }}" decoding="async">
                                @endif
                                @if($member->experienceYears > 0)
                                    <div class="team-details__big-text">{{ trans_choice('team::team.details.experience_badge', $member->experienceYears, ['years' => $member->experienceYears]) }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-7 col-lg-6">
                        <div class="team-details__top-right">
                            <div class="team-details__top-content">
                                <h2 class="h3 team-details__top-name">{{ $member->name }}
                                    @if(filled($member->position))<span class="color1">/ {{ $member->position }}</span>@endif
                                </h2>
                                @if(filled($member->shortBio))
                                    <p class="team-details__text-1 team-details__text-2">{{ $member->shortBio }}</p>
                                @endif
                                @if($member->email || $phoneHref || $website || $member->departmentLabel)
                                    <div class="info-outer-box">
                                        @if($member->email || $phoneHref || $website)
                                            <div class="info-left">
                                                @if($member->email)
                                                    <div class="team-details-contact mb-30">
                                                        <h3 class="h5 title">{{ __('team::team.details.email') }}</h3>
                                                        <div class="text"><a class="text-reset" href="mailto:{{ $member->email }}" dir="ltr">{{ $member->email }}</a></div>
                                                    </div>
                                                @endif
                                                @if($phoneHref)
                                                    <div class="team-details-contact mb-30">
                                                        <h3 class="h5 title">{{ __('team::team.details.phone') }}</h3>
                                                        <div class="text"><a class="text-reset" href="tel:{{ $phoneHref }}" dir="ltr">{{ $member->phone }}</a></div>
                                                    </div>
                                                @endif
                                                @if($website)
                                                    <div class="team-details-contact">
                                                        <h3 class="h5 title">{{ __('team::team.details.website') }}</h3>
                                                        <div class="text"><a class="text-reset" href="{{ $website }}" target="_blank" rel="noopener noreferrer" dir="ltr">{{ $website }}</a></div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                        @if($member->departmentLabel)
                                            <div class="info-right">
                                                <div class="team-details-contact">
                                                    <h3 class="h5 title">{{ __('team::team.details.department') }}</h3>
                                                    <div class="text">{{ $member->departmentLabel }}</div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                                @include('team::front.partials._social-links', ['socialLinks' => $member->socialLinks, 'variant' => 'icons'])
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="team-details__bottom">
                @if($biography->toHtml() !== '')
                    <h2 class="h4 team-details__bottom-left-title">{{ $member->bioTitle ?: __('team::team.details.biography_heading') }}</h2>
                    <div class="team-details__bottom-left-text">{{ $biography }}</div>
                @endif

                <div class="row">
                    @if($canSubmitInquiry ?? false)
                    <div class="{{ $hasExpertise ? 'col-xl-6 col-lg-6' : 'col-12' }}">
                        <div class="team-details__bottom-left {{ $hasExpertise ? '' : 'team-details__bottom-left--wide' }}">
                            <h2 class="h4 team-details__bottom-left-title">{{ __('team::team.details.contact_heading') }}</h2>
                            <p class="team-details__bottom-left-text">{{ __('team::team.details.contact_note') }}</p>
                            @include('team::front.partials._inquiry-form')
                        </div>
                    </div>
                    @endif
                    @if($hasExpertise)
                        <div class="{{ ($canSubmitInquiry ?? false) ? 'col-xl-6 col-lg-6' : 'col-12' }}">
                            <div class="team-details__bottom-right">
                                @if($hasSkills)
                                    <h2 class="h4 team-details__bottom-left-title">{{ $member->skillsHeading ?: __('team::team.details.best_skills') }}</h2>
                                    @if(filled($member->skillsSummary))
                                        <p class="team-details__bottom-left-text">{{ $member->skillsSummary }}</p>
                                    @endif
                                    @if($skills->isNotEmpty())
                                        <div class="team-details__progress">
                                            @foreach($skills as $skill)
                                                @php($percent = max(0, min(100, (int) $skill->percentage)))
                                                <div class="team-details__progress-single">
                                                    <h3 class="h4 team-details__progress-title">{{ $skill->title }}</h3>
                                                    <div class="bar {{ $loop->last ? 'marb-0' : '' }}" role="progressbar"
                                                        aria-label="{{ $skill->title }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                                                        <div class="bar-inner count-bar" data-percent="{{ $percent }}%">
                                                            <div class="count-text">{{ $percent }}%</div>
                                                        </div>
                                                    </div>
                                                    <noscript>{{ $percent }}%</noscript>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif

                                @if($experiences->isNotEmpty())
                                    <div class="team-details__experience {{ $hasSkills ? 'mt-4' : '' }}">
                                        <h2 class="h4 team-details__bottom-left-title">{{ __('team::team.details.experience_heading') }}</h2>
                                        <ul class="list-unstyled mb-0">
                                            @foreach($experiences as $experience)
                                                <li class="mb-3">
                                                    <h3 class="h5 mb-1">{{ $experience->company }}</h3>
                                                    <div class="team-details__bottom-left-text mb-0">{{ $experience->role }}</div>
                                                    @if(filled($experience->periodLabel))
                                                        <small dir="auto">{{ $experience->periodLabel }}</small>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if(!empty($authorArticles))
                    <div class="team-details__articles mt-5">
                        <h2 class="h4 team-details__bottom-left-title">{{ __('team::team.details.authored_articles', ['name' => $member->name]) }}</h2>
                        <ul class="row list-unstyled">
                            @foreach($authorArticles as $article)
                                <li class="col-md-4 mb-3">
                                    @if(filled($article->publishedAtLabel))
                                        <small class="d-block mb-2">{{ $article->publishedAtLabel }}</small>
                                    @endif
                                    <h3 class="h5"><a href="{{ $article->url }}">{{ $article->title }}</a></h3>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
