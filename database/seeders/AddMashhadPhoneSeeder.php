<?php

namespace Database\Seeders;

use App\Support\Phone;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddMashhadPhoneSeeder
 *
 * Moves the Mashhad representative's number out of the main contact phone
 * (where both numbers were listed together) into the branch's own phone, so
 * the head office in Takestan shows only its number and «نمایندگی مشهد» shows
 * its own.
 *
 * Safe to run more than once: a branch phone already set is kept, and the
 * number is only removed from the main phone if it is still there.
 */
class AddMashhadPhoneSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمایندگی مشهد: انتقال شماره‌ی ۰۹۱۵۴۳۷۳۱۳۷ از دفتر مرکزی به نمایندگی';

    protected const NUMBER = '09154373137';

    public function run(): void
    {
        if (blank(SiteSettings::get('branch_phone'))) {
            SiteSettings::set('branch_phone', self::NUMBER, 'contact');
            $this->command?->info('Branch phone set.');
        }

        $main = (string) SiteSettings::get('contact_phone');
        $numbers = Phone::numbers($main);
        $kept = array_values(array_filter($numbers, fn ($n) => Phone::tel($n) !== Phone::tel(self::NUMBER)));

        if ($numbers && count($kept) < count($numbers) && $kept) {
            SiteSettings::set('contact_phone', implode(' - ', $kept), 'contact');
            $this->command?->info('Main phone is now: ' . implode(' - ', $kept));
        } else {
            $this->command?->info('Main phone left as it is.');
        }
    }
}
