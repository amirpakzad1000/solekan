<div class="service-sidebar">
    <div class="sidebar-widget service-sidebar-single">
        <nav class="sidebar-service-list" aria-label="{{ $fa ? 'خدمات دیگر' : 'Explore services' }}">
            <ul>
                <li class="current"><a href="{{ $service->path() }}" class="current" aria-current="page"><i class="fas fa-angle-right" aria-hidden="true"></i><span>{{ $pageTitle }}</span></a></li>
                @foreach($relatedServices as $related)
                    <li><a href="{{ $related->path() }}"><i class="fas fa-angle-right" aria-hidden="true"></i><span>{{ $related->translations->firstWhere('locale', $locale)?->title }}</span></a></li>
                @endforeach
            </ul>
        </nav>
        @php
            $phone = (string) setting('contact_phone', '');
            $tel = preg_replace('/[^0-9+]/', '', strtr($phone, array_combine(preg_split('//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY), str_split('0123456789'))));
        @endphp
        <div class="service-details-help">
            <div class="help-shape-1"></div>
            <div class="help-shape-2"></div>
            <h2 class="help-title">{{ $fa ? 'برای دریافت مشاوره با ما تماس بگیرید' : 'Contact us for advice' }}</h2>
            <div class="help-icon"><span class="lnr-icon-phone-handset" aria-hidden="true"></span></div>
            <div class="help-contact">
                <p>{{ $fa ? 'با کارشناسان ما در ارتباط باشید' : 'Talk to an expert' }}</p>
                @if($tel && preg_match('/\d/', $tel))
                    <a href="tel:{{ $tel }}" dir="ltr">{{ $phone }}</a>
                @else
                    <a href="{{ $contactUrl }}">{{ $fa ? 'تماس با ما' : 'Contact us' }}</a>
                @endif
            </div>
        </div>
        @if($service->documents->isNotEmpty())
            <div class="sidebar-widget service-sidebar-single mt-4">
                @foreach($service->documents as $document)
                    <div class="service-sidebar-single-btn wow fadeInUp mb-2" data-wow-delay="0.5s">
                        <a href="{{ $document->getUrl() }}" class="theme-btn btn-style-one d-grid" download>
                            <span class="btn-title"><span class="fas {{ $document->mime_type === 'application/pdf' ? 'fa-file-pdf' : 'fa-file' }}" aria-hidden="true"></span> {{ $fa ? 'دریافت' : 'Download' }} {{ $document->name }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
