@php
    $iconMap = [
        'linkedin' => ['fa-brands fa-linkedin-in', 'LinkedIn'],
        'github' => ['fa-brands fa-github', 'GitHub'],
        'twitter' => ['fa-brands fa-twitter', 'X / Twitter'],
        'instagram' => ['fa-brands fa-instagram', 'Instagram'],
        'website' => ['fa-solid fa-globe', __('team::team.details.website')],
    ];
    $isList = ($variant ?? 'list') === 'list';
    $links = collect($socialLinks)->filter(static function ($url, $network) use ($iconMap) {
        return isset($iconMap[$network]) && is_string($url)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            && (bool) parse_url($url, PHP_URL_HOST);
    });
@endphp

@if($links->isNotEmpty())
    @if($isList)
        <ul class="social-icon">
    @else
        <div class="team-details__social">
    @endif
    @foreach($links as $network => $url)
        @if($isList)<li>@endif
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $iconMap[$network][1] }}">
            <i class="{{ $iconMap[$network][0] }}" aria-hidden="true"></i>
        </a>
        @if($isList)</li>@endif
    @endforeach
    @if($isList)
        </ul>
    @else
        </div>
    @endif
@endif
