@php
    $title = $item->translation($locale)?->title ?? $item->title;
    $slug = $item->getSlugForLocale($locale);
    $thumb = $item->getFirstMediaUrl('featured_image_small', 'featured_small')
        ?: $item->getFirstMediaUrl('featured_image_small') ?: $item->featured_image_url;
    $service = (\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled() ? $item->services : collect())->first();
    $category = $item->category?->title ?: ($service?->translations->firstWhere('locale', $locale)?->title ?? $service?->translations->first()?->title ?? $service?->title);
@endphp
@if($slug)
    @php $url = route('front.portfolios.show', ['locale' => $locale, 'portfolio' => $slug]); @endphp
    <div class="{{ in_array($index % 4, [0, 3], true) ? 'col-xl-7' : 'col-xl-5' }} col-lg-6">
        <div class="project-block-two">
            <div class="inner-block">
                @if($thumb)
                    <div class="image">
                        <a href="{{ $url }}" aria-label="{{ $title }}">
                            <img src="{{ $thumb }}" alt="{{ $title }}" loading="lazy" decoding="async">
                            <img src="{{ $thumb }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                            <span class="view-button">{{ $locale === 'fa' ? 'مشاهده جزئیات' : 'View Details' }}<i class="fa-light fa-arrow-up-right"></i></span>
                        </a>
                    </div>
                @endif
                <div class="content">
                    @if($category)<div class="sub-title">{{ $category }}</div>@endif
                    <h2 class="h4 title"><a href="{{ $url }}">{{ $title }}</a></h2>
                </div>
            </div>
        </div>
    </div>
@endif
