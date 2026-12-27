<?php

namespace Studiobarg\Service\Domain\ValueObjects;

enum SectionLayout: string
{
    case HERO = 'hero';                     // سکشن اصلی و هدر صفحه
    case TEXT_IMAGE = 'text_image';         // متن یک طرف، تصویر طرف دیگر
    case FEATURES_GRID = 'features_grid';   // شبکه ای از ویژگی ها (مثلا 3 ستونه)
    case PROCESS_STEPS = 'process_steps';   // مراحل انجام کار
    case ACCORDION = 'accordion';           // مناسب برای سوالات متداول یا تب بندی
    case CALL_TO_ACTION = 'cta';            // بخش دعوت به اقدام
    case CUSTOM_HTML = 'custom_html';       // در صورتی که نیاز به کد کاستوم بود
}
