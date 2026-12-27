@if($secTitle)<h2 class="h3 title mb-3">{{ $secTitle }}</h2>@endif
@if($secDescription)<p class="text">{{ $secDescription }}</p>@endif
@php
    $url = $section->video_url;
    $settings = $metadata['settings'] ?? [];
    $host = strtolower(parse_url($url ?? '', PHP_URL_HOST) ?? '');
    $embed = null;
    if (in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $params);
        $id = $host === 'youtu.be' ? basename(parse_url($url, PHP_URL_PATH) ?? '') : ($params['v'] ?? basename(parse_url($url, PHP_URL_PATH) ?? ''));
        if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) $embed = 'https://www.youtube.com/embed/' . $id;
    } elseif (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
        $id = basename(parse_url($url, PHP_URL_PATH) ?? '');
        if (ctype_digit($id)) $embed = 'https://player.vimeo.com/video/' . $id;
    }
    $localUrl = is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\');
    $safeUrl = $localUrl || (filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true));
@endphp
@if($embed)
    <div class="ratio ratio-16x9 mb-5"><iframe src="{{ $embed }}" title="{{ $secTitle ?: ($locale === 'fa' ? 'ویدیو پروژه' : 'Project video') }}" loading="lazy" allowfullscreen></iframe></div>
@elseif($safeUrl && preg_match('/\.(mp4|webm|ogg)$/i', parse_url($url, PHP_URL_PATH) ?? ''))
    <video src="{{ $url }}" class="w-100 mb-5" preload="metadata" playsinline
        @if($settings['controls'] ?? true) controls @endif
        @if(!empty($settings['autoplay']) && !empty($settings['muted'])) autoplay @endif
        @if(!empty($settings['loop'])) loop @endif
        @if(!empty($settings['muted'])) muted @endif></video>
@elseif($safeUrl)
    <p class="text mb-5"><a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $locale === 'fa' ? 'مشاهده ویدیو' : 'Watch video' }}</a></p>
@endif
@if($secContent)<div class="text mb-5">{!! $secContent !!}</div>@endif
