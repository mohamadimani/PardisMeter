<?php

namespace App\Support\Analytics;

/**
 * One name per traffic source, across the three ways a visit records it.
 *
 * A visit through a tagged link carries utm_source ("divar"); one from a
 * known site carries a name from Referer ("Google", "Torob"); anything else
 * only has the host it came from. KEY_SQL folds those into one lower-case
 * key, in that order of trust, so "divar" from a tagged link and "Divar" from
 * a referer count as the same source. LABELS gives the keys people will see
 * a Persian name; anything not listed is shown as it is.
 */
class Sources
{
    /** The source key of a visit row, as SQL (see the class docblock). */
    public const KEY_SQL = "LOWER(COALESCE(NULLIF(utm_source, ''), NULLIF(search_engine, ''), NULLIF(referer_host, ''), 'direct'))";

    /** @var array<string, string> key => Persian name */
    public const LABELS = [
        'direct' => 'مستقیم',

        // Marketplaces and classifieds
        'divar' => 'دیوار',
        'torob' => 'ترب',
        'basalam' => 'باسلام',
        'digikala' => 'دیجی‌کالا',
        'sheypoor' => 'شیپور',
        'emalls' => 'ایمالز',

        // Social and messengers
        'instagram' => 'اینستاگرام',
        'insta' => 'اینستاگرام',
        'telegram' => 'تلگرام',
        'whatsapp' => 'واتساپ',
        'bale' => 'بله',
        'rubika' => 'روبیکا',
        'eitaa' => 'ایتا',
        'soroush' => 'سروش',
        'aparat' => 'آپارات',
        'youtube' => 'یوتیوب',
        'linkedin' => 'لینکدین',
        'facebook' => 'فیسبوک',
        'x (twitter)' => 'ایکس (توییتر)',
        'virgool' => 'ویرگول',

        // Search engines and maps
        'google' => 'گوگل',
        'bing' => 'بینگ',
        'yandex' => 'یاندکس',
        'duckduckgo' => 'داک‌داک‌گو',
        'neshan' => 'نشان',
        'balad' => 'بلد',

        // Our own channels
        'sms' => 'پیامک',
        'email' => 'ایمیل',
        'card' => 'کارت ویزیت',
        'qr' => 'کد QR',
    ];

    /** Lower-cases and trims a utm_source or referer name into a key. */
    public static function key(?string $value): string
    {
        $key = mb_strtolower(trim((string) $value));

        return $key === '' ? 'direct' : $key;
    }

    /** The Persian name of a key, or the key itself when it has none. */
    public static function label(?string $key): string
    {
        $key = static::key($key);

        return self::LABELS[$key] ?? $key;
    }
}
