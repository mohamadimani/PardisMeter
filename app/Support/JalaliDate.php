<?php

namespace App\Support;

use DateTimeInterface;

class JalaliDate
{
    private const MONTHS = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
        5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
        9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    public static function convert(DateTimeInterface $date): array
    {
        $gy = (int) $date->format('Y') - 1600;
        $gm = (int) $date->format('n');
        $gd = (int) $date->format('j');
        $gMonthDays = [31, self::isGregorianLeap($gy) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        $gDayNo = (365 * $gy)
            + intdiv($gy + 3, 4)
            - intdiv($gy + 99, 100)
            + intdiv($gy + 399, 400);

        for ($i = 0; $i < $gm - 1; $i++) {
            $gDayNo += $gMonthDays[$i];
        }
        $gDayNo += $gd - 1;

        $jDayNo = $gDayNo - 79;
        $jNp = intdiv($jDayNo, 12053);
        $jDayNo %= 12053;

        $jy = 979 + (33 * $jNp) + (4 * intdiv($jDayNo, 1461));
        $jDayNo %= 1461;

        if ($jDayNo >= 366) {
            $jy += intdiv($jDayNo - 1, 365);
            $jDayNo = ($jDayNo - 1) % 365;
        }

        if ($jDayNo < 186) {
            $jm = 1 + intdiv($jDayNo, 31);
            $jd = 1 + ($jDayNo % 31);
        } else {
            $jm = 7 + intdiv($jDayNo - 186, 30);
            $jd = 1 + (($jDayNo - 186) % 30);
        }

        return ['year' => $jy, 'month' => $jm, 'day' => $jd];
    }

    public static function toGregorian(int $year, int $month, int $day = 1): \Carbon\Carbon
    {
        $jy = $year + 1595;
        $days = -355667
            + (365 * $jy)
            + (intdiv($jy, 33) * 8)
            + intdiv(($jy % 33) + 3, 4);

        $days += $month < 7 ? (($month - 1) * 31) : (186 + (($month - 7) * 30));
        $days += $day - 1;

        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) $days++;
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;
        $monthDays = [31, self::isGregorianLeap($gy) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $gm = 1;

        while ($gm <= 12 && $gd > $monthDays[$gm - 1]) {
            $gd -= $monthDays[$gm - 1];
            $gm++;
        }

        return \Carbon\Carbon::create($gy, $gm, $gd)->startOfDay();
    }

    public static function format(DateTimeInterface $date, bool $withYear = false): string
    {
        $jalali = self::convert($date);
        $value = sprintf('%02d/%02d', $jalali['month'], $jalali['day']);

        if ($withYear) {
            $value = $jalali['year'] . '/' . $value;
        }

        return self::persianDigits($value);
    }

    public static function monthTitle(DateTimeInterface $date): string
    {
        $jalali = self::convert($date);

        return self::MONTHS[$jalali['month']] . ' ' . self::persianDigits((string) $jalali['year']);
    }

    public static function persianDigits(string $value): string
    {
        return strtr($value, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /**
     * Today in the display timezone (Tehran) as a UTC [start, end] pair, for
     * querying stored UTC timestamps. today() alone is the UTC day, which put
     * anything between 00:00 and 03:30 Tehran on the wrong day.
     *
     * @return array{0: \Carbon\Carbon, 1: \Carbon\Carbon}
     */
    public static function todayBounds(): array
    {
        $now = \Carbon\Carbon::now(LocalizedDate::displayTimezone());

        return [$now->copy()->startOfDay()->utc(), $now->copy()->endOfDay()->utc()];
    }

    /**
     * The current Jalali month as Gregorian Y-m-d [first, last], for date
     * columns. "This month" for the owner means Aban, not November.
     *
     * @return array{0: string, 1: string}
     */
    public static function currentMonthRange(): array
    {
        $j = self::convert(\Carbon\Carbon::now(LocalizedDate::displayTimezone()));
        $first = self::toGregorian($j['year'], $j['month'], 1);
        $next = $j['month'] === 12 ? self::toGregorian($j['year'] + 1, 1, 1) : self::toGregorian($j['year'], $j['month'] + 1, 1);

        return [$first->toDateString(), $next->subDay()->toDateString()];
    }

    private static function isGregorianLeap(int $year): bool
    {
        return ($year % 400 === 0) || (($year % 4 === 0) && ($year % 100 !== 0));
    }
}
