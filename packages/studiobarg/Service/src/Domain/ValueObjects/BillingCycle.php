<?php

namespace Studiobarg\Service\Domain\ValueObjects;

enum BillingCycle: string
{
    case ONE_TIME = 'one_time'; // پرداخت یکباره (مثلا طراحی لوگو)
    case MONTHLY = 'monthly';   // ماهانه (مثلا سئو)
    case YEARLY = 'yearly';     // سالانه (مثلا هاست و پشتیبانی)
    case CUSTOM = 'custom';     // توافقی / پروژه‌ای
}
