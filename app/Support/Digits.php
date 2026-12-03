<?php

namespace App\Support;

/**
 * Numbers in the locale's own digits: "۵ دقیقه" on a Persian page, not
 * "5 دقیقه" beside a date that LocalizedDate already prints as "۱۸ مهر".
 */
class Digits
{
    protected const SETS = [
        'fa' => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        'ps' => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        'ur' => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        'ar' => ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
    ];

    public static function localize(int|string|null $value, ?string $locale = null): string
    {
        $set = self::SETS[$locale ?? app()->getLocale()] ?? null;

        return $set === null
            ? (string) $value
            : str_replace(range(0, 9), $set, (string) $value);
    }
}
