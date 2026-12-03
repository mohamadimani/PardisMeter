<?php

namespace App\Support;

/**
 * Turns the free-text phone setting into numbers a tel: link can dial.
 *
 * The setting is typed by hand in the panel and may hold more than one number
 * ("09191930406 - 09154373137"). Put straight into href="tel:…", that dialled
 * nothing useful, and stripping every non-digit glued both numbers into one.
 * So the text is split on the separators people use between numbers first:
 * a dash or slash with spaces around it, a comma, or «و». A dash with no
 * spaces stays inside a number, as in a landline like 028-12345678.
 */
class Phone
{
    /** @return list<string> each number as written, for display */
    public static function numbers(?string $value): array
    {
        $parts = preg_split('/\s+[-–—\/|]\s+|[،,؛;|]|\s+و\s+/u', trim((string) $value)) ?: [];

        return array_values(array_filter(
            array_map('trim', $parts),
            fn (string $part) => preg_match('/\d|[۰-۹٠-٩]/u', $part) === 1,
        ));
    }

    /**
     * A number ready for href="tel:…": digits only, Persian or Arabic digits
     * converted, and an Iranian 0-prefixed number written as +98… so it also
     * dials from abroad (and from a QR code scanned outside Iran).
     */
    public static function tel(?string $number): string
    {
        $digits = strtr((string) $number, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $digits = preg_replace('/[^\d+]/', '', $digits);

        return preg_match('/^0\d{10}$/', $digits) ? '+98' . substr($digits, 1) : $digits;
    }

    /** The tel: value for the first number in the setting. */
    public static function firstTel(?string $value): string
    {
        return static::tel(static::numbers($value)[0] ?? $value);
    }
}
