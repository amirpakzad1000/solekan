@php
    $services = (\Studiobarg\Portfolio\Infrastructure\Models\PortfolioModel::serviceLinksEnabled() ? $portfolio->services : collect())->map(fn ($service) => $service->translations->firstWhere('locale', $locale)?->title ?? $service->translations->first()?->title ?? $service->title)->filter()->implode($locale === 'fa' ? '، ' : ', ');
    $date = fn ($value) => $value ? ($locale === 'fa' ? \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($value))->format('Y/m/d') : \Carbon\Carbon::parse($value)->format('M Y')) : null;
    $rows = [
        [$locale === 'fa' ? 'کارفرما' : 'Client', $trans?->client_name ?: $portfolio->client_name],
        [$locale === 'fa' ? 'دسته‌بندی' : 'Category', $portfolio->category?->title ?: $services],
        [$locale === 'fa' ? 'تاریخ شروع' : 'Start date', $date($portfolio->start_date)],
        [$locale === 'fa' ? 'تاریخ پایان' : 'End date', $date($portfolio->end_date)],
    ];
    $projectUrl = filter_var($portfolio->project_url, FILTER_VALIDATE_URL) && in_array(parse_url($portfolio->project_url, PHP_URL_SCHEME), ['http', 'https'], true) ? $portfolio->project_url : null;
    $rows = array_filter($rows, fn ($row) => filled($row[1]));
@endphp
@if($hero || $rows || $projectUrl)
    <div class="project-details__top">
        @if($hero)
            <div class="project-details__img fix"><img data-speed=".8" src="{{ $hero }}" alt="{{ $title }}" fetchpriority="high" decoding="async"></div>
        @endif
        @if($rows || $projectUrl)
            <div class="project-details__details-box">
                <ul class="list-unstyled project-details__details-list">
                    @foreach($rows as [$label, $value])
                        <li><p class="project-details__client">{{ $label }}:</p><div class="h6 project-details__name">{{ $value }}</div></li>
                    @endforeach
                    @if($projectUrl)
                        <li><p class="project-details__client">{{ $locale === 'fa' ? 'وب‌سایت' : 'Website' }}:</p><div class="h6 project-details__name"><a href="{{ $projectUrl }}" target="_blank" rel="noopener noreferrer">{{ parse_url($projectUrl, PHP_URL_HOST) }}</a></div></li>
                    @endif
                </ul>
            </div>
        @endif
    </div>
@endif
