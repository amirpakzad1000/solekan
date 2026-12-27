@if($secTitle)<h2 class="h3 title mb-3">{{ $secTitle }}</h2>@endif
@if($secDescription)<p class="text">{{ $secDescription }}</p>@endif
@php
    $image = $section->getFirstMediaUrl('image') ?: $section->image;
    $badge = $metadata['badge'] ?? null;
    $badge = is_array($badge) ? ($badge[$locale] ?? $badge['fa'] ?? $badge['en'] ?? '') : $badge;
@endphp
@if($badge)<p class="text">{{ $badge }}</p>@endif
@if($image)<div class="image mb-5"><img class="w-100" src="{{ asset($image) }}" alt="{{ $secTitle ?? '' }}" loading="lazy" decoding="async"></div>@endif
@foreach($metadata['stats'] ?? [] as $stat)
    @php
        $statTitle = $stat['title'] ?? '';
        $statDescription = $stat['description'] ?? '';
        $statTitle = is_array($statTitle) ? ($statTitle[$locale] ?? $statTitle['fa'] ?? $statTitle['en'] ?? '') : $statTitle;
        $statDescription = is_array($statDescription) ? ($statDescription[$locale] ?? $statDescription['fa'] ?? $statDescription['en'] ?? '') : $statDescription;
    @endphp
    @if(filled($stat['value'] ?? null) || $statTitle || $statDescription)
        <p class="text"><strong>{{ $stat['value'] ?? '' }} {{ $statTitle }}</strong> {{ $statDescription }}</p>
    @endif
@endforeach
@php
    $subImages = collect(['sub_image_1', 'sub_image_2', 'sub_image_3'])->map(fn ($collection) => $section->getFirstMediaUrl($collection) ?: ($metadata[$collection] ?? null))->filter(fn ($url) => is_string($url) && $url !== '');
@endphp
@if($subImages->isNotEmpty())
<div class="row mb-5">
    @foreach($subImages as $subImage)
        <div class="col-md-4"><img class="w-100" src="{{ asset($subImage) }}" alt="" loading="lazy" decoding="async"></div>
    @endforeach
</div>
@endif
@if($secContent)<div class="text mb-5">{!! $secContent !!}</div>@endif
