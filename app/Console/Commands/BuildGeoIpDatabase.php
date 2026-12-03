<?php

namespace App\Console\Commands;

use App\Support\Analytics\GeoIp;
use Illuminate\Console\Command;

/**
 * Turns a public IP-to-country CSV into the compact binary GeoIp reads.
 *
 * Run this on a machine that has internet — not on the server, which cannot
 * download anything. The resulting file is small enough to upload once and
 * refresh every few months.
 *
 * Get a free CSV from either of these (both CC-BY licensed):
 *   https://db-ip.com/db/download/ip-to-country-lite
 *   https://lite.ip2location.com/database/db1-ip-country
 *
 * Accepted input shapes, auto-detected:
 *   "1.0.0.0","1.0.0.255","AU"          ← dotted range   (db-ip)
 *   "16777216","16777471","AU","..."    ← numeric range  (ip2location)
 */
class BuildGeoIpDatabase extends Command
{
    protected $signature = 'analytics:build-geoip
                            {csv : Path to the IP-to-country CSV}
                            {--output= : Where to write the binary (defaults to the path GeoIp reads)}';

    protected $description = 'ساخت فایل باینری تشخیص کشور از روی CSV';

    public function handle(): int
    {
        $csv = $this->argument('csv');

        if (! is_file($csv)) {
            $this->error("فایل پیدا نشد: {$csv}");

            return self::FAILURE;
        }

        $output = $this->option('output') ?: GeoIp::path();
        @mkdir(dirname($output), 0775, true);

        $in = fopen($csv, 'rb');

        if ($in === false) {
            $this->error('CSV باز نشد.');

            return self::FAILURE;
        }

        // Collected in memory first: the source is not guaranteed to be sorted,
        // and a binary search is only correct on sorted data. ~200k rows of
        // [int, string] is a few tens of MB — fine on a desktop, which is where
        // this runs.
        $ranges = [];
        $skipped = 0;
        $line = 0;

        $this->info('در حال خواندن CSV…');

        while (($row = fgetcsv($in)) !== false) {
            $line++;

            if ($row === [null] || count($row) < 3) {
                $skipped++;
                continue;
            }

            [$start, , $country] = $row;

            $startLong = $this->toLong($start);
            $country = strtoupper(trim((string) $country));

            if ($startLong === null || ! preg_match('/^[A-Z]{2}$/', $country)) {
                $skipped++;
                continue;
            }

            $ranges[] = [$startLong, $country];

            if ($line % 50000 === 0) {
                $this->line('  ' . number_format($line) . ' ردیف…');
            }
        }

        fclose($in);

        if ($ranges === []) {
            $this->error('هیچ ردیف معتبری پیدا نشد. ساختار CSV را بررسی کنید.');

            return self::FAILURE;
        }

        $this->info('مرتب‌سازی ' . number_format(count($ranges)) . ' بازه…');
        usort($ranges, fn ($a, $b) => $a[0] <=> $b[0]);

        // Consecutive ranges of the same country collapse into one record: the
        // lookup only needs the point where the country changes.
        $this->info('نوشتن فایل باینری…');
        $out = fopen($output, 'wb');
        $written = 0;
        $previousCountry = null;

        foreach ($ranges as [$startLong, $country]) {
            if ($country === $previousCountry) {
                continue;
            }

            fwrite($out, pack('N', $startLong) . $country);
            $previousCountry = $country;
            $written++;
        }

        fclose($out);
        GeoIp::flush();

        $this->newLine();
        $this->info('انجام شد.');
        $this->table(['', ''], [
            ['فایل', $output],
            ['ردیف‌های خوانده‌شده', number_format($line)],
            ['ردیف‌های نامعتبر', number_format($skipped)],
            ['رکوردهای نوشته‌شده', number_format($written)],
            ['حجم', number_format(filesize($output) / 1048576, 2) . ' مگابایت'],
        ]);

        // Prove it works before anyone relies on it.
        $this->newLine();
        $this->line('آزمایش:');
        foreach (['8.8.8.8' => 'US', '1.1.1.1' => 'AU', '5.160.0.1' => 'IR'] as $ip => $expected) {
            $got = GeoIp::country($ip) ?? '—';
            $this->line(sprintf('  %-12s → %-3s %s', $ip, $got, $got === $expected ? '✓' : "(انتظار: {$expected})"));
        }

        return self::SUCCESS;
    }

    /** Accepts both "1.0.0.0" and "16777216". */
    protected function toLong(mixed $value): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            $long = (int) $value;

            return $long >= 0 && $long <= 4294967295 ? $long : null;
        }

        if (filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return (int) sprintf('%u', ip2long($value));
        }

        return null;
    }
}
