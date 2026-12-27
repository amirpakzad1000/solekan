@if($secTitle)<h2 class="h3 title mb-3">{{ $secTitle }}</h2>@endif
@if($secDescription)<p class="text">{{ $secDescription }}</p>@endif
@php
    $storedImages = collect($metadata['images'] ?? [])->filter(fn ($image) => is_array($image) && !empty($image['url']));
    $mediaImages = $section->getMedia('gallery')->map(fn ($media) => ['url' => $media->getUrl(), 'alt' => $media->name]);
    $images = $storedImages->isNotEmpty() ? $storedImages : $mediaImages;
@endphp
@if($images->count() === 1)
    @php $image = $images->first(); @endphp
    <div class="image mb-5">
        <img class="w-100" src="{{ $image['url'] }}" alt="{{ $image['alt'] ?? $secTitle ?? '' }}" loading="lazy" decoding="async">
        @if(!empty($image['caption']))<p class="text">{{ $image['caption'] }}</p>@endif
    </div>
@elseif($images->isNotEmpty())
    <div class="swiper project-image-slider mb-5">
        <div class="swiper-wrapper">
            @foreach($images as $image)
                <div class="swiper-slide">
                    <div class="image">
                        <img class="w-100" src="{{ $image['url'] }}" alt="{{ $image['alt'] ?? $secTitle ?? '' }}" loading="lazy" decoding="async">
                        @if(!empty($image['caption']))<p class="text">{{ $image['caption'] }}</p>@endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
@if($secContent)<div class="text mb-5">{!! $secContent !!}</div>@endif
