@extends(config('portfolio.presentation.front_layout', 'portfolio::layouts.standalone'))

@section('creovibe-home', '1')

@php
    $locale = app()->getLocale();
    $listLabel = $locale === 'fa' ? 'نمونه‌کارها' : 'Portfolio';
@endphp

@section('title', $listLabel)
@section('description', $locale === 'fa' ? 'مشاهده نمونه‌کارهای استودیو بارگ' : 'Browse Studio Barg portfolio projects')

@section('content')
    @include('FrontPortfolio::partials.page-title', ['heading' => $listLabel])
    <section class="projects-section-two">
        <div class="container">
            <div class="row">
                @forelse($portfolios as $portfolio)
                    @include('FrontPortfolio::partials.card', ['item' => $portfolio, 'index' => $loop->index])
                @empty
                    <div class="col-12 text-center py-5"><p>{{ $locale === 'fa' ? 'نمونه‌کاری برای نمایش وجود ندارد.' : 'No projects to display.' }}</p></div>
                @endforelse
            </div>
            @if($portfolios->hasPages())
                <nav aria-label="{{ $listLabel }}" class="mt-4">
                    {{ $portfolios->onEachSide(1)->links('vendor.pagination.bootstrap-4') }}
                </nav>
            @endif
        </div>
    </section>
@endsection
