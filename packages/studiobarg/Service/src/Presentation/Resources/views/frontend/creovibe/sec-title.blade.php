@php
    $fa = $fa ?? (app()->getLocale() === 'fa');
    $title = trim((string) ($title ?? ''));
    $subtitle = trim((string) ($subtitle ?? ''));
    $description = $description ?? null;
    $hasDescription = is_string($description) ? trim($description) !== '' : !empty($description);
    $showArrow = $showArrow ?? true;
    $extraClass = trim((string) ($extraClass ?? ''));
    // SplitType ("chars") breaks Persian cursive ligatures; SplitText ("words") preserves them.
    $titleAnimClass = $fa ? 'denge-words' : 'text-reveal-anim';
    $titleContent = $hasDescription
        ? (isset($renderContent) && is_callable($renderContent)
            ? $renderContent($description)
            : e((string) $description))
        : '';
@endphp
@if($title !== '' || $subtitle !== '' || $hasDescription)
    <div class="sec-title{{ $subtitle === '' ? ' service-sec-title--no-sub' : '' }}{{ $extraClass !== '' ? ' ' . $extraClass : '' }}">
        <div class="row align-items-center">
            <div class="{{ $hasDescription ? 'col-lg-7' : 'col-12' }}">
                @if($subtitle !== '')
                    <div class="sub-title denge-words">{{ $subtitle }}</div>
                @endif
                @if($title !== '')
                    <h2 class="h2 title {{ $titleAnimClass }}"@if(!empty($titleId)) id="{{ $titleId }}"@endif>{{ $title }}@if($showArrow) <img class="arrow-shape" src="{{ asset('front/assets/images/icons/arrow-shape2.png') }}" alt="" loading="lazy" decoding="async">@endif</h2>
                @endif
            </div>
            @if($hasDescription)
                <div class="col-lg-5">
                    <div class="text denge-fade">{!! $titleContent !!}</div>
                </div>
            @endif
        </div>
    </div>
@endif
