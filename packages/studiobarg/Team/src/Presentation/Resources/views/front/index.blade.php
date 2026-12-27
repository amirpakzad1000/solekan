@extends(config('team.presentation.front_layout', 'team::layouts.standalone'))

@section('creovibe-home', '1')

@push('head')
    @if(isset($seoHead) && $seoHead->html !== '')
        {!! $seoHead->html !!}
    @endif
@endpush

@section('content')
    @include('team::front.partials._page-title', [
        'pageTitle' => __('team::team.archive.page_title'),
        'breadcrumbs' => [['label' => __('team::team.archive.breadcrumb_current')]],
    ])

    <section class="team-section pb-0 team-creovibe">
        <div class="container">
            <div class="row">
                @forelse($members as $member)
                    @php($memberUrl = route('team.show', ['locale' => $locale, 'slug' => $member->slug]))
                    <div class="col-xxl-3 col-lg-4 col-md-6">
                        <article class="team-block">
                            <div class="inner-block">
                                @if(filled($member->cardImageUrl))
                                <div class="image-box">
                                    <a href="{{ $memberUrl }}" aria-label="{{ $member->name }}">
                                        {{-- Both images are required by the supplied Creovibe hover effect. --}}
                                        @if(filled(config('team.presentation.assets_root')))
                                            <img src="{{ $member->cardImageUrl }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                                        @endif
                                        <img src="{{ $member->cardImageUrl }}" alt="{{ $member->name }}" loading="lazy" decoding="async">
                                    </a>
                                </div>
                                @endif
                                <div class="content-box">
                                    <div class="info">
                                        <h2 class="h5 title"><a href="{{ $memberUrl }}">{{ $member->name }}</a></h2>
                                        @if(filled($member->position))
                                            <div class="designation">{{ $member->position }}</div>
                                        @endif
                                    </div>
                                    @include('team::front.partials._social-links', ['socialLinks' => $member->socialLinks, 'variant' => 'list'])
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12 text-center py-5">
                        <p>{{ __('team::team.archive.empty_state') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
