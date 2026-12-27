<div class="breadcrumb-wrapper section-padding bg-cover"
     style="background-image: url({{ asset('front/assets/img/breadcrumb.jpg') }});">
    <div class="container">
        <div class="page-heading">
            <h1 class="wow fadeInUp" data-wow-delay=".3s">سرویس محبوب</h1>
            <ul class="breadcrumb-items wow fadeInUp" data-wow-delay=".5s">
                <!-- خانه -->
                <li>
                    <a href="{{ url('/') }}">خانه</a>
                </li>
                <li>
                    <i class="fas fa-chevron-left"></i>
                </li>
                <!-- صفحه خدمات -->
                <li>
                    <a href="{{ route('services.index') }}">خدمات</a>
                </li>
                <li>
                    <i class="fas fa-chevron-left"></i>
                </li>
                <!-- دسته‌بندی سرویس -->
                @php
                    $__cat = $category ?? ($service->category ?? null);
                @endphp
                @if($__cat instanceof \Studiobarg\Category\Infrastructure\EloquentCategory)
                    <li>
                        <a href="{{ route('services.category.show', $__cat->slug) }}">{{ $__cat->title }}</a>
                    </li>
                @else
                    <li>بدون دسته‌بندی</li>
                @endif
                <li>
                    <i class="fas fa-chevron-left"></i>
                </li>
                <!-- عنوان سرویس -->
                <li class="style-1">{{ $service->title }}</li>
            </ul>
        </div>
    </div>
</div>
