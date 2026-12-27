@php
    // Keep configured service-wide growth content, not the old hard-coded default percentages.
    $growth = collect(['grow_sub_title', 'grow_title', 'grow_description', 'grow_stat_1_value', 'grow_stat_1_title', 'grow_stat_1_desc', 'grow_stat_2_value', 'grow_stat_2_title', 'grow_stat_2_desc'])
        ->mapWithKeys(fn ($key) => [$key => setting("service.{$key}")])
        ->map(fn ($value) => is_string($value) ? trim($value) : '');
@endphp
@if($growth->filter()->isNotEmpty())
    <section class="content mt-40">
        @include('service::frontend.creovibe.sec-title', [
            'subtitle' => $growth['grow_sub_title'],
            'title' => $growth['grow_title'],
            'description' => $growth['grow_description'],
        ])
        <div class="row g-3">
            @foreach([1, 2] as $i)
                @if($growth["grow_stat_{$i}_title"] || $growth["grow_stat_{$i}_value"])
                    <div class="col-md-6">
                        <p><strong>{{ $growth["grow_stat_{$i}_value"] }}</strong> {{ $growth["grow_stat_{$i}_title"] }}</p>
                        @if($growth["grow_stat_{$i}_desc"])<p>{{ $growth["grow_stat_{$i}_desc"] }}</p>@endif
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
