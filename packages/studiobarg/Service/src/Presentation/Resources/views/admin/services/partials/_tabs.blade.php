<div class="tab">
    <ul class="nav nav-tabs">
        <li class="nav-item">
            <a class="nav-link active" data-toggle="tab" href="#fa_tab">فارسی</a>
        </li>

        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#en_tab">English</a>
        </li>

        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#hero_tab">بخش هیرو (Hero)</a>
        </li>

        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#section_tab">افزودن بخش محتوا</a>
        </li>

        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#plan_tab">پلن های قیمت</a>
        </li>

        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#setting_tab">تنظیمات</a>
        </li>
    </ul>

    <div class="tab-content">
        @include('service::admin.services.partials._tab-fa')
        @include('service::admin.services.partials._tab-en')
        @include('service::admin.services.partials._tab-hero')
        @include('service::admin.services.partials._tab-setting')
        @include('service::admin.services.partials._tab-section')
        @include('service::admin.services.partials._tab-plan')
    </div>
</div>
