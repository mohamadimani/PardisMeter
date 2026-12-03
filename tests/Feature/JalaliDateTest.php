<?php

namespace Tests\Feature;

use App\Support\JalaliDate;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class JalaliDateTest extends TestCase
{
    public function test_nowruz_is_formatted_as_first_of_farvardin(): void
    {
        $date = Carbon::create(2024, 3, 20, 12, 0, 0);

        $this->assertSame(['year' => 1403, 'month' => 1, 'day' => 1], JalaliDate::convert($date));
        $this->assertSame('۱۴۰۳/۰۱/۰۱', JalaliDate::format($date, true));
        $this->assertSame('فروردین ۱۴۰۳', JalaliDate::monthTitle($date));
    }

    public function test_jalali_first_day_converts_back_to_gregorian_nowruz(): void
    {
        $this->assertSame('2024-03-20', JalaliDate::toGregorian(1403, 1, 1)->toDateString());
        $this->assertSame('2024-03-19', JalaliDate::toGregorian(1402, 12, 29)->toDateString());
    }

    public function test_date_before_nowruz_belongs_to_previous_jalali_year(): void
    {
        $date = Carbon::create(2024, 3, 19, 12, 0, 0);

        $this->assertSame(['year' => 1402, 'month' => 12, 'day' => 29], JalaliDate::convert($date));
    }
}
