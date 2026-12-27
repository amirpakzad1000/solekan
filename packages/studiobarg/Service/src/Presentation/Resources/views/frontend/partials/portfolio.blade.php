<!-- Portfolio Section -->
<section class="portfolio-section section-padding">
    <div class="container">
        <div class="section-title text-center">
            <span class="sub-content wow fadeInUp">
                <img src="{{ asset('front/assets/img/bale.png') }}" alt="icon" loading="lazy" decoding="async">
                @lang('service::front.portfolio_subtitle')
            </span>
            <h2 class="wow fadeInUp" data-wow-delay=".3s">
                @lang('service::front.portfolio_title')
            </h2>
            <p class="wow fadeInUp" data-wow-delay=".5s">
                @lang('service::front.portfolio_description')
            </p>
        </div>

        <div class="row">
            @php
                $portfolios = \Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::query()
                    ->where('status', true)
                    ->with(['media', 'slugs', 'translations'])
                    ->latest()
                    ->take(3)
                    ->get();
            @endphp

            @forelse($portfolios as $index => $portfolio)
                @php
                    $pSlug = $portfolio->slug ?? $portfolio->getSlugForLocale(app()->getLocale());
                @endphp
                @if($pSlug)
                <div class="col-xl-4 col-lg-6 col-md-6 wow fadeInUp" data-wow-delay="{{ 0.3 + ($index * 0.2) }}s">
                    <div class="project-card-items">
                        <div class="project-image">
                            <x-media-image
                                :model="$portfolio"
                                collection="featured_image_large"
                                conversion="featured_large"
                                :src="$portfolio->getFirstMediaUrl('featured_image_large') ?: asset('front/assets/img/portfolio/01.jpg')"
                                alt="{{ e($portfolio->title) }}"
                                loading="lazy"
                                decoding="async"
                            />
                        </div>
                        <div class="project-content">
                            <h3><a href="{{ route('front.portfolios.show', ['locale' => app()->getLocale(), 'portfolio' => $pSlug]) }}">{{ e($portfolio->title) }}</a></h3>
                            <p>{{ \Illuminate\Support\Str::limit($portfolio->description, 100) }}</p>
                            <a href="{{ route('front.portfolios.show', ['locale' => app()->getLocale(), 'portfolio' => $pSlug]) }}" class="theme-btn bg-2">
                                @lang('service::front.view_details') <i class="far fa-arrow-left"></i>
                            </a>
                        </div>
                    </div>
                </div>
                @endif
            @empty
                {{-- No portfolios found, skip --}}
            @endforelse
        </div>
    </div>
</section>
