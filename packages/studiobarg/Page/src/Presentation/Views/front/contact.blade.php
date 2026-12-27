@extends('Front::layout.master')

@section('creovibe-home', '1')
@section('title', $metaTitle ?? $pageVm->seoTitle ?? $pageVm->title)
@section('description', $pageVm->seoDescription ?: ($metaDescription ?? $pageVm->title))

@include('Page::front.creovibe.assets')

@php
    $locale = $pageVm->locale;
    $fa = $locale === 'fa';
    $phone = trim((string) (setting('contact_phone', '') ?: '+989351508358'));
    $email = trim((string) (setting('contact_email', '') ?: 'info@studiobarg.com'));
    $addressSetting = trim((string) setting('contact_address', ''));
    $address = $addressSetting ?: __('front::messages.contact_page.address');
    $phoneAscii = strtr($phone, array_combine(preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
    $phoneLink = preg_replace('/[^0-9+]/', '', $phoneAscii);
    $phoneValid = preg_match('/^\+?[0-9]{5,15}$/D', $phoneLink);
    $emailValid = filter_var($email, FILTER_VALIDATE_EMAIL);
    $formName = $form?->getNameForLocale($locale);
@endphp

@section('content')
    <div class="page-creovibe-contact">
        @include('Page::front.creovibe.title')

        <section class="contact-details pt-120 pb-80">
            <div class="container">
                <div class="row gy-5">
                    <div class="col-xl-7 col-lg-6">
                        <div class="section-title mb-30">
                            <div class="sub-title">
                                @include('Page::front.creovibe.contact-star')
                                <span>{{ $fa ? 'ارسال پیام' : 'Send us a message' }}</span>
                            </div>
                            <h2 class="h3 title split-text split-in-right">{{ $formName ?: __('front::messages.contact_page.form_title') }}</h2>
                        </div>

                        @if(session('success'))
                            <div class="alert alert-success" role="status">{{ session('success') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($selectionUnavailable ?? false)
                            <div class="alert alert-warning" role="status">
                                {{ $fa ? 'پلن انتخابی در دسترس نیست؛ می‌توانید درخواست عمومی ثبت کنید یا پلن دیگری انتخاب کنید.' : 'The selected plan is unavailable. You can send a general inquiry or choose another plan.' }}
                                @if(\Illuminate\Support\Facades\Route::has('services.index'))
                                    <a class="alert-link" href="{{ route('services.index', ['locale' => $locale]) }}">{{ $fa ? 'مشاهده خدمات' : 'View services' }}</a>
                                @endif
                            </div>
                        @elseif(!empty($selection))
                            <div class="selection-summary border rounded p-3 mb-4">
                                <dl class="mb-2">
                                    @foreach($selection['summary'] as $label => $value)
                                        <dt>{{ $label }}</dt><dd class="mb-2">{{ $value }}</dd>
                                    @endforeach
                                </dl>
                                <a href="{{ route('pages.contact', ['locale' => $locale]) }}">{{ $fa ? 'حذف انتخاب و درخواست عمومی' : 'Clear selection and send a general inquiry' }}</a>
                            </div>
                        @endif

                        @if($form)
                            <x-dynamic-component component="form-form" :form="$form" variant="creovibe-contact" class="contact-form-items"
                                :submission-context="!empty($selection) ? ['type' => $selection['type']] + $selection['fields'] : []"/>
                        @else
                            <p>{{ $fa ? 'فرم تماس موقتاً در دسترس نیست.' : 'Contact form is temporarily unavailable.' }}</p>
                        @endif
                    </div>
                    <div class="col-xl-5 col-lg-6">
                        <div class="contact-details__right">
                            <div class="section-title mb-30">
                                <div class="sub-title">
                                    @include('Page::front.creovibe.contact-star')
                                    <span>{{ __('front::messages.contact_page.section_label') }}</span>
                                </div>
                                <h2 class="h3 title split-text split-in-right">{{ __('front::messages.contact_page.heading') }}</h2>
                                <div class="text mt-3 page-copy">{{ __('front::messages.contact_page.intro') }}</div>
                            </div>
                            <ul class="list-unstyled contact-details__info">
                                @if($phone !== '')
                                    <li class="d-block d-sm-flex align-items-sm-center">
                                        <div class="icon"><span class="lnr-icon-phone-plus" aria-hidden="true"></span></div>
                                        <div class="text ml-xs--0 mt-xs-10">
                                            <h3 class="h5 mb-1">{{ __('front::messages.contact_page.phone') }}</h3>
                                            @if($phoneValid)
                                                <a href="tel:{{ $phoneLink }}" dir="ltr">{{ $phone }}</a>
                                            @else
                                                <span dir="ltr">{{ $phone }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endif
                                @if($email !== '')
                                    <li class="d-block d-sm-flex align-items-sm-center">
                                        <div class="icon"><span class="lnr-icon-envelope1" aria-hidden="true"></span></div>
                                        <div class="text ml-xs--0 mt-xs-10">
                                            <h3 class="h5 mb-1">{{ __('front::messages.contact_page.email') }}</h3>
                                            @if($emailValid)
                                                <a href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a>
                                            @else
                                                <span dir="ltr">{{ $email }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endif
                                @if($address !== '')
                                    <li class="d-block d-sm-flex align-items-sm-center">
                                        <div class="icon"><span class="lnr-icon-location" aria-hidden="true"></span></div>
                                        <div class="text ml-xs--0 mt-xs-10">
                                            <h3 class="h5 mb-1">{{ $fa ? 'آدرس' : 'Address' }}</h3>
                                            <span>{{ $address }}</span>
                                        </div>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if($addressSetting !== '')
            <section class="map-section" aria-label="{{ $fa ? 'نقشه موقعیت استودیو بارگ' : 'StudioBarg location' }}">
                <iframe class="map w-100" src="https://maps.google.com/maps?{{ http_build_query(['q' => $addressSetting, 'hl' => $locale, 'z' => 14, 'output' => 'embed'], '', '&', PHP_QUERY_RFC3986) }}"
                        title="{{ $fa ? 'نقشه موقعیت استودیو بارگ' : 'StudioBarg location' }}" loading="lazy" referrerpolicy="no-referrer" allowfullscreen></iframe>
            </section>
        @endif

        @include('Page::front.creovibe.contact-faq')
    </div>
@endsection
