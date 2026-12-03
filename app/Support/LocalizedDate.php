<?php

namespace App\Support;

use DateTimeInterface;
use IntlDateFormatter;

/**
 * Formats a date using the calendar/numerals/month-names that match each locale,
 * powered by ICU (ext-intl) so no extra package is needed:
 *   fa → Jalali (Solar Hijri), Persian month names + digits   e.g. ۴ مرداد ۱۴۰۵
 *   ps → Solar Hijri, Pashto (Afghanistan)                    e.g. ۴ زمری ۱۴۰۵
 *   ur → Gregorian, Urdu month names + digits                 e.g. ۲۶ جولائی ۲۰۲۶
 *   ar → Gregorian, Arabic month names + digits               e.g. ٢٦ يوليو ٢٠٢٦
 *   en → Gregorian, English                                   e.g. 26 July 2026
 */
class LocalizedDate
{
    /** ICU locale (with calendar keyword) per app locale. 'persian' = Solar Hijri. */
    protected const ICU_LOCALES = [
        'fa' => 'fa_IR@calendar=persian',
        'ps' => 'ps_AF@calendar=persian',
        'ur' => 'ur_PK@numbers=arabext',
        'ar' => 'ar',
        'en' => 'en',
    ];

    /**
     * @param  ?string  $timezone  Render the instant in this zone instead of the
     *                             one the date object happens to carry. Pass
     *                             displayTimezone() for anything with a clock time.
     */
    public static function format(?DateTimeInterface $date, ?string $locale = null, string $pattern = 'd MMMM y', ?string $timezone = null): string
    {
        if (! $date) {
            return '';
        }

        $locale = $locale ?: app()->getLocale();
        $icuLocale = self::ICU_LOCALES[$locale] ?? 'en';

        $formatter = new IntlDateFormatter(
            $icuLocale,
            IntlDateFormatter::LONG,
            IntlDateFormatter::NONE,
            $timezone ?: self::icuTimezone($date),
            IntlDateFormatter::TRADITIONAL,
            $pattern,
        );

        return $formatter->format($date) ?: '';
    }

    /** Where a stored UTC instant should be shown — see config/app.php. */
    public static function displayTimezone(): string
    {
        return config('app.display_timezone') ?: (config('app.timezone') ?: 'UTC');
    }

    /**
     * A stored timestamp as Jalali date + clock, in the display timezone.
     *
     * Separate from toJalali(): that one formats in whatever zone the date
     * carries, which is right for a plain calendar date like a project's
     * completion day — converting a midnight-UTC date could walk it onto the
     * wrong day. Anything with a real time of day belongs here instead.
     */
    public static function toJalaliDateTime(?DateTimeInterface $date, string $pattern = 'yyyy/MM/dd HH:mm'): ?string
    {
        if (! $date) {
            return null;
        }

        return self::format($date, 'fa', $pattern, self::displayTimezone()) ?: null;
    }

    /**
     * A timezone id ICU will accept.
     *
     * A date parsed from an ISO string ending in "Z" carries a DateTimeZone whose
     * name is literally "Z". ICU only knows region ids and "GMT+hh:mm", so it
     * throws U_ILLEGAL_ARGUMENT_ERROR on that. Bare offsets like "+03:30" are
     * rewritten, and anything else unrecognised falls back to the app timezone.
     */
    protected static function icuTimezone(DateTimeInterface $date): string
    {
        $name = $date->getTimezone()?->getName() ?: 'UTC';

        if ($name === 'Z' || $name === 'z') {
            return 'UTC';
        }

        if (preg_match('/^[+-]\d{2}:?\d{2}$/', $name)) {
            return 'GMT' . $name;
        }

        if (in_array($name, \DateTimeZone::listIdentifiers(), true) || $name === 'UTC') {
            return $name;
        }

        return config('app.timezone') ?: 'UTC';
    }

    /**
     * Gregorian date → "۱۴۰۴/۰۶/۲۰" for a Jalali text input in the panel.
     *
     * Done with ICU rather than a Jalali package: the host cannot reach
     * github.com, so composer cannot run there, and adding a dependency would
     * mean shipping a new vendor/ by hand for one date field.
     */
    public static function toJalali(?DateTimeInterface $date): ?string
    {
        if (! $date) {
            return null;
        }

        return self::format($date, 'fa', 'yyyy/MM/dd');
    }

    /**
     * "۱۴۰۵/۰۷/۱۹ ۱۴:۳۰" read as display-timezone (Tehran) wall time → the UTC
     * "Y-m-d H:i:s" the database stores, or null when unparseable. The time is
     * optional and defaults to midnight.
     *
     * The inverse of toJalaliDateTime(), for the article publish field.
     */
    public static function fromJalaliDateTime(?string $value): ?string
    {
        $value = trim(strtr((string) $value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]));

        if (! preg_match('/^(\S+)(?:\s+(\d{1,2}):(\d{2}))?$/', $value, $m)) {
            return null;
        }

        $date = self::fromJalali($m[1]);
        $hour = (int) ($m[2] ?? 0);
        $minute = (int) ($m[3] ?? 0);

        if ($date === null || $hour > 23 || $minute > 59) {
            return null;
        }

        return \Illuminate\Support\Carbon::parse(
            sprintf('%s %02d:%02d:00', $date, $hour, $minute),
            self::displayTimezone(),
        )->utc()->format('Y-m-d H:i:s');
    }

    /**
     * "۱۴۰۴/۰۶/۲۰" or "1404/6/20" → Y-m-d Gregorian, or null when unparseable.
     *
     * Persian and Arabic-Indic digits are normalised first, because a keyboard
     * set to Persian produces ۱۲۳ while a pasted value may be 123.
     */
    public static function fromJalali(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '-' => '/', '.' => '/',
        ]);

        if (! preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $value, $m)) {
            return null;
        }

        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'UTC',
            IntlDateFormatter::TRADITIONAL,
            'yyyy/MM/dd',
        );

        // ICU is lenient by default and rolls "1405/13/01" or "1405/02/99"
        // forward into a later date instead of rejecting it.
        $formatter->setLenient(false);

        $timestamp = $formatter->parse(sprintf('%04d/%02d/%02d', $m[1], $m[2], $m[3]));

        return $timestamp === false ? null : gmdate('Y-m-d', $timestamp);
    }
}
