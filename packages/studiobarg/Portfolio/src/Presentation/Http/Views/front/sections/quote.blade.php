@if($secContent)
    @if($secTitle)<h2 class="h3 title mb-3">{{ $secTitle }}</h2>@endif
    <blockquote class="text mb-5">
        <p>{{ $secContent }}</p>
        @if($secDescription)<cite>{{ $secDescription }}</cite>@endif
    </blockquote>
@endif
