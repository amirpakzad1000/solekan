@foreach($sections as $section)
    @if((int) $section->status !== 1 || !in_array($section->type, \Studiobarg\Portfolio\Domain\ValueObjects\SectionType::allowedTypes(), true))
        @continue
    @endif
    @php
        $sectionTranslation = $section->translation($locale);
        $secTitle = $sectionTranslation?->title;
        $secDescription = $sectionTranslation?->description;
        $secContent = $sectionTranslation?->content;
        $metadata = $section->metadata ?? [];
    @endphp
    @include('FrontPortfolio::sections.' . $section->type)
@endforeach
