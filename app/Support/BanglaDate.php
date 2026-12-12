<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Bangla numerals, Gregorian dates in Bangla and the revised Bangla calendar (Bangladesh, 2019). */
class BanglaDate
{
    public const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public const EN_MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    public const BN_MONTHS = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];

    public const DAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    public static function digits($value): string
    {
        return str_replace(range(0, 9), self::DIGITS, (string) $value);
    }

    /** e.g. ১০ ডিসেম্বর ২০২৬, রাত ০১:২৬ */
    public static function format(CarbonInterface $d, bool $withTime = true): string
    {
        $s = $d->day.' '.self::EN_MONTHS[$d->month - 1].' '.$d->year;
        if ($withTime) {
            $h = (int) $d->format('G');
            $part = $h < 4 ? 'রাত' : ($h < 12 ? 'সকাল' : ($h < 15 ? 'দুপুর' : ($h < 18 ? 'বিকাল' : ($h < 20 ? 'সন্ধ্যা' : 'রাত'))));
            $s .= ', '.$part.' '.$d->format('h:i');
        }

        return self::digits($s);
    }

    /** Revised Bangla calendar: 1 Boishakh = 14 April; Boishakh–Ashwin 31 days, Falgun 30 in leap years, others 30 (Falgun 29). */
    public static function bangla(CarbonInterface $d): array
    {
        $y = $d->year;
        $start = $d->copy()->setDate($y, 4, 14)->startOfDay();
        if ($d->lt($start)) {
            $start = $start->subYear();
        }
        $bnYear = $start->year - 593;
        $leap = $start->copy()->addYear()->isLeapYear(); // Falgun falls in Feb of the next Gregorian year
        $lengths = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, $leap ? 30 : 29, 30];
        $days = (int) $start->diffInDays($d->copy()->startOfDay());
        $m = 0;
        while ($m < 11 && $days >= $lengths[$m]) {
            $days -= $lengths[$m];
            $m++;
        }

        return ['day' => $days + 1, 'month' => self::BN_MONTHS[$m], 'year' => $bnYear];
    }

    public static function banglaString(CarbonInterface $d): string
    {
        $b = self::bangla($d);

        return self::digits($b['day']).' '.$b['month'].' '.self::digits($b['year']).' বঙ্গাব্দ';
    }
}
