<?php

namespace App\Support\Analytics;

/**
 * IPv4 → ISO country code, from a local file. No network call.
 *
 * The server cannot reach ip-api.com — that block is why "/" used to redirect
 * Iranian visitors to /en — so an online lookup is not an option here. It also
 * cannot install a GeoIP extension or a composer package, because vendor/ is
 * uploaded by hand.
 *
 * The file is a flat array of fixed-width records, sorted by range start:
 *
 *     [4 bytes: range start, big-endian uint32][2 bytes: country code]
 *
 * Six bytes per range, roughly 1.5 MB for the whole IPv4 space. Fixed width is
 * what allows a binary search straight in the file: ~21 seeks for any address,
 * with no parsing and no memory beyond a few bytes. A CSV of the same data
 * would have to be read line by line or held in memory entirely.
 *
 * Build it with:  php artisan analytics:build-geoip <csv>
 *
 * Absent file → null everywhere, and the rest of the analytics keeps working.
 */
class GeoIp
{
    public const RECORD_SIZE = 6;

    protected static ?string $path = null;
    protected static int $records = -1;

    /** @var array<string, ?string> per-request memo; a crawler hits many URLs from one IP */
    protected static array $memo = [];

    public static function path(): string
    {
        return self::$path ??= storage_path('app/geoip/ipv4-country.bin');
    }

    public static function isAvailable(): bool
    {
        return self::recordCount() > 0;
    }

    public static function recordCount(): int
    {
        if (self::$records >= 0) {
            return self::$records;
        }

        $path = self::path();

        if (! is_file($path)) {
            return self::$records = 0;
        }

        return self::$records = intdiv((int) filesize($path), self::RECORD_SIZE);
    }

    /** Forget the cached file handle state — used by the builder command. */
    public static function flush(): void
    {
        self::$records = -1;
        self::$memo = [];
    }

    public static function country(?string $ip): ?string
    {
        if (blank($ip)) {
            return null;
        }

        if (array_key_exists($ip, self::$memo)) {
            return self::$memo[$ip];
        }

        return self::$memo[$ip] = self::lookup($ip);
    }

    protected static function lookup(string $ip): ?string
    {
        // IPv6 is not in the table. Rather than guess, leave it unknown.
        $long = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            ? sprintf('%u', ip2long($ip))
            : null;

        if ($long === null) {
            return null;
        }

        $target = (int) $long;
        $count = self::recordCount();

        if ($count === 0) {
            return null;
        }

        $handle = @fopen(self::path(), 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            // Rightmost record whose start is <= the address.
            $lo = 0;
            $hi = $count - 1;
            $found = null;

            while ($lo <= $hi) {
                $mid = intdiv($lo + $hi, 2);

                fseek($handle, $mid * self::RECORD_SIZE);
                $chunk = fread($handle, self::RECORD_SIZE);

                if ($chunk === false || strlen($chunk) < self::RECORD_SIZE) {
                    return null;
                }

                $start = unpack('N', substr($chunk, 0, 4))[1];

                if ($start <= $target) {
                    $found = substr($chunk, 4, 2);
                    $lo = $mid + 1;
                } else {
                    $hi = $mid - 1;
                }
            }

            if ($found === null || $found === '??') {
                return null;
            }

            $code = strtoupper(trim($found));

            return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Persian names for the codes this site actually sees, so the dashboard is
     * not a column of two-letter codes. Anything unlisted falls back to the code.
     *
     * @var array<string, string>
     */
    public const NAMES = [
        'IR' => 'ایران',
        'AF' => 'افغانستان',
        'PK' => 'پاکستان',
        'IQ' => 'عراق',
        'TR' => 'ترکیه',
        'AE' => 'امارات',
        'SA' => 'عربستان',
        'QA' => 'قطر',
        'KW' => 'کویت',
        'OM' => 'عمان',
        'BH' => 'بحرین',
        'AZ' => 'آذربایجان',
        'AM' => 'ارمنستان',
        'GE' => 'گرجستان',
        'TM' => 'ترکمنستان',
        'TJ' => 'تاجیکستان',
        'UZ' => 'ازبکستان',
        'US' => 'آمریکا',
        'CA' => 'کانادا',
        'GB' => 'انگلستان',
        'DE' => 'آلمان',
        'FR' => 'فرانسه',
        'NL' => 'هلند',
        'SE' => 'سوئد',
        'NO' => 'نروژ',
        'DK' => 'دانمارک',
        'FI' => 'فنلاند',
        'IT' => 'ایتالیا',
        'ES' => 'اسپانیا',
        'PT' => 'پرتغال',
        'BE' => 'بلژیک',
        'AT' => 'اتریش',
        'CH' => 'سوئیس',
        'PL' => 'لهستان',
        'CZ' => 'چک',
        'RO' => 'رومانی',
        'RU' => 'روسیه',
        'UA' => 'اوکراین',
        'CN' => 'چین',
        'JP' => 'ژاپن',
        'KR' => 'کره جنوبی',
        'IN' => 'هند',
        'ID' => 'اندونزی',
        'MY' => 'مالزی',
        'SG' => 'سنگاپور',
        'TH' => 'تایلند',
        'VN' => 'ویتنام',
        'AU' => 'استرالیا',
        'NZ' => 'نیوزیلند',
        'BR' => 'برزیل',
        'AR' => 'آرژانتین',
        'MX' => 'مکزیک',
        'ZA' => 'آفریقای جنوبی',
        'EG' => 'مصر',
        'MA' => 'مراکش',
        'NG' => 'نیجریه',
        'KE' => 'کنیا',
        'IE' => 'ایرلند',
        'GR' => 'یونان',
        'HU' => 'مجارستان',
        'BG' => 'بلغارستان',
        'RS' => 'صربستان',
        'HR' => 'کرواسی',
        'LT' => 'لیتوانی',
        'LV' => 'لتونی',
        'EE' => 'استونی',
        'IL' => 'اسرائیل',
        'HK' => 'هنگ‌کنگ',
        'TW' => 'تایوان',
    ];

    public static function name(?string $code): string
    {
        if (blank($code)) {
            return 'نامشخص';
        }

        return self::NAMES[strtoupper($code)] ?? strtoupper($code);
    }

    /** Regional-indicator flag emoji for a country code. */
    public static function flag(?string $code): string
    {
        if (blank($code) || ! preg_match('/^[A-Za-z]{2}$/', $code)) {
            return '🌐';
        }

        $code = strtoupper($code);

        return mb_chr(0x1F1E6 + ord($code[0]) - 65, 'UTF-8')
            . mb_chr(0x1F1E6 + ord($code[1]) - 65, 'UTF-8');
    }
}
