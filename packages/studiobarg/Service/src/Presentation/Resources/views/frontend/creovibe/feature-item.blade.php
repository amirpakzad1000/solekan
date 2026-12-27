@if($feature['image_id'] !== '')
    <x-media-image :media="$feature['image_id']" conversion="public" alt="" loading="lazy" decoding="async" class="img-fluid mb-2" />
@elseif($feature['image'])
    <img src="{{ $feature['image'] }}" alt="" class="img-fluid mb-2" loading="lazy" decoding="async">
@endif
@if($feature['step_title'] !== '')<p class="mb-1">{{ $feature['step_title'] }}</p>@endif
@if($feature['title'] !== '')<h3 class="h5">{{ $feature['title'] }}</h3>@endif
@if($feature['description'] !== '')<div class="article-content">{!! $renderContent($feature['description']) !!}</div>@endif
