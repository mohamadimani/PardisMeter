<?php

namespace App\Support\ExecutiveReport;

use App\Support\JalaliDate;
use App\Support\LocalizedDate;
use Illuminate\Support\Carbon;

/**
 * The time window one morning report covers, in Tehran time.
 *
 * Timestamps (due_at, remind_at…) are stored in UTC, so "today" is queried as
 * a UTC range; calendar dates (transaction_date, due_date) are compared with
 * the Tehran Y-m-d. The week is the Iranian week, Saturday to Friday.
 */
final class ReportPeriod
{
    public readonly Carbon $now;          // Tehran
    public readonly string $today;        // Y-m-d, Tehran
    public readonly Carbon $dayStartUtc;
    public readonly Carbon $dayEndUtc;
    public readonly string $weekStart;    // Y-m-d, Saturday
    public readonly string $weekEnd;      // Y-m-d, Friday
    public readonly int $upcomingDays;

    public function __construct(?Carbon $now = null, int $upcomingDays = 7)
    {
        $tz = LocalizedDate::displayTimezone();
        $this->now = ($now ?? Carbon::now())->copy()->setTimezone($tz);
        $this->today = $this->now->toDateString();
        $this->dayStartUtc = $this->now->copy()->startOfDay()->utc();
        $this->dayEndUtc = $this->now->copy()->endOfDay()->utc();
        $this->weekStart = $this->now->copy()->startOfWeek(Carbon::SATURDAY)->toDateString();
        $this->weekEnd = $this->now->copy()->endOfWeek(Carbon::FRIDAY)->toDateString();
        $this->upcomingDays = $upcomingDays;
    }

    public function upcomingEndDate(): string
    {
        return $this->now->copy()->addDays($this->upcomingDays)->toDateString();
    }

    public function upcomingEndUtc(): Carbon
    {
        return $this->now->copy()->addDays($this->upcomingDays)->endOfDay()->utc();
    }

    /** A UTC instant → "HH:mm" or Jalali date-time in Tehran, for the report. */
    public static function time(?\DateTimeInterface $instant): ?string
    {
        return $instant ? LocalizedDate::toJalaliDateTime($instant, 'HH:mm') : null;
    }

    public static function dateTime(?\DateTimeInterface $instant): ?string
    {
        return $instant ? LocalizedDate::toJalaliDateTime($instant) : null;
    }

    public static function date(mixed $date): ?string
    {
        return $date ? LocalizedDate::toJalali($date instanceof \DateTimeInterface ? $date : Carbon::parse($date)) : null;
    }

    /** Whole days from today to a calendar date (negative = in the past). */
    public function daysUntil(string $date): int
    {
        return (int) Carbon::parse($this->today)->diffInDays(Carbon::parse($date), false);
    }

    public function meta(): array
    {
        return [
            'date' => $this->today,
            'date_jalali' => LocalizedDate::format($this->now, 'fa', 'EEEE d MMMM y', LocalizedDate::displayTimezone()),
            'week' => [$this->weekStart, $this->weekEnd],
            'week_jalali' => self::date($this->weekStart) . ' تا ' . self::date($this->weekEnd),
            'upcoming_days' => $this->upcomingDays,
            'timezone' => LocalizedDate::displayTimezone(),
            'month_jalali' => JalaliDate::monthTitle($this->now),
        ];
    }
}
