@php
    $features = $metadata['features'] ?? [];
    $features = $features[$locale] ?? $features['fa'] ?? $features['en'] ?? $features;
    $features = collect($features)->map(fn ($feature) => is_array($feature) ? ($feature['title'] ?? $feature['text'] ?? '') : $feature)->filter()->values();
@endphp
@if($secTitle || $secDescription || $secContent || $features->isNotEmpty())
    <div class="row mb-5">
        @if($secTitle)<div class="col-lg-5"><h2 class="h3 project-title-big-title">{{ $secTitle }}</h2></div>@endif
        <div class="{{ $secTitle ? 'col-lg-7' : 'col-12' }}">
            @if($secDescription)<p class="text">{{ $secDescription }}</p>@endif
            @if($secContent)<div class="text">{!! $secContent !!}</div>@endif
            @if($features->isNotEmpty())
                <div class="feature-list mt-4">
                    @foreach($features->chunk((int) ceil($features->count() / 2)) as $group)
                        <ul>
                            @foreach($group as $feature)<li><i class="icon fa-solid fa-circle-check"></i> {{ $feature }}</li>@endforeach
                        </ul>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif
