<?php

namespace App\Support\Analytics;

/**
 * Classifies where a visit came from.
 *
 * The distinction that matters commercially is search vs social vs direct:
 * a search visitor was looking for something, a social visitor was handed a
 * link, and a direct visitor already knew the address. Lumping them together
 * as "referrer" hides which of the three is actually growing.
 */
class Referer
{
    /** @var array<string, string> host fragment => engine name */
    protected const SEARCH = [
        'google.' => 'Google',
        'bing.com' => 'Bing',
        'duckduckgo.com' => 'DuckDuckGo',
        'yahoo.' => 'Yahoo',
        'yandex.' => 'Yandex',
        'baidu.com' => 'Baidu',
        'ecosia.org' => 'Ecosia',
        'brave.com' => 'Brave Search',
        'startpage.com' => 'Startpage',
        'ask.com' => 'Ask',
        'naver.com' => 'Naver',
        // Iranian engines
        'parsijoo.ir' => 'Parsijoo',
        'yooz.ir' => 'Yooz',
        'neshan.org' => 'Neshan',
    ];

    /** @var array<string, string> host fragment => network name */
    protected const SOCIAL = [
        'instagram.com' => 'Instagram',
        't.me' => 'Telegram',
        'telegram.me' => 'Telegram',
        'telegram.org' => 'Telegram',
        'whatsapp.com' => 'WhatsApp',
        'wa.me' => 'WhatsApp',
        'linkedin.com' => 'LinkedIn',
        'lnkd.in' => 'LinkedIn',
        'twitter.com' => 'X (Twitter)',
        'x.com' => 'X (Twitter)',
        't.co' => 'X (Twitter)',
        'facebook.com' => 'Facebook',
        'fb.com' => 'Facebook',
        'youtube.com' => 'YouTube',
        'youtu.be' => 'YouTube',
        'pinterest.' => 'Pinterest',
        'reddit.com' => 'Reddit',
        'tiktok.com' => 'TikTok',
        'aparat.com' => 'Aparat',
        'rubika.ir' => 'Rubika',
        'eitaa.com' => 'Eitaa',
        'bale.ai' => 'Bale',
        'soroush' => 'Soroush',
        'virgool.io' => 'Virgool',
    ];

    /**
     * Marketplaces, classifieds and price-comparison sites — the places the
     * business advertises or sells, and so the referrals it most wants named.
     * Their apps usually send no Referer; that is what tagged /go/ links are
     * for (App\Models\CampaignLink). This catches visits from their websites.
     *
     * @var array<string, string> host fragment => name
     */
    protected const MARKETPLACE = [
        'divar.ir' => 'Divar',
        'torob.com' => 'Torob',
        'basalam.com' => 'Basalam',
        'digikala.com' => 'Digikala',
        'sheypoor.com' => 'Sheypoor',
        'emalls.ir' => 'Emalls',
        'balad.ir' => 'Balad',
    ];

    /**
     * @param  ?string  $referer  the Referer header
     * @param  ?string  $selfHost  this site's host, to spot internal navigation
     * @param  array<string, mixed>  $query  the request's query string
     * @return array{referer:?string, referer_host:?string, referer_type:string, search_engine:?string, utm_source:?string, utm_medium:?string, utm_campaign:?string}
     */
    public static function classify(?string $referer, ?string $selfHost, array $query = []): array
    {
        $utmSource = self::clean($query['utm_source'] ?? null);
        $utmMedium = self::clean($query['utm_medium'] ?? null);
        $utmCampaign = self::clean($query['utm_campaign'] ?? null);

        $host = null;
        $type = 'direct';
        $engine = null;

        if (filled($referer)) {
            $host = parse_url($referer, PHP_URL_HOST) ?: null;
            $host = $host ? mb_strtolower(preg_replace('/^www\./', '', $host)) : null;
        }

        if ($host !== null) {
            $bareSelf = $selfHost ? mb_strtolower(preg_replace('/^www\./', '', $selfHost)) : null;

            if ($bareSelf !== null && $host === $bareSelf) {
                // Someone moving between pages of this site. Counting these as
                // referrals would make the site its own biggest traffic source.
                $type = 'internal';
            } elseif ($engine = self::match($host, self::SEARCH)) {
                $type = 'search';
            } elseif (self::match($host, self::SOCIAL)) {
                $type = 'social';
                $engine = self::match($host, self::SOCIAL);
            } elseif ($engine = self::match($host, self::MARKETPLACE)) {
                $type = 'marketplace';
            } else {
                $type = 'referral';
            }
        }

        // A tagged link is a campaign regardless of which host sent it — that is
        // the whole point of tagging it. Checked last so it wins.
        if ($utmSource !== null || $utmCampaign !== null) {
            $type = 'campaign';
        }

        return [
            'referer' => self::clean($referer, 500),
            'referer_host' => $host,
            'referer_type' => $type,
            'search_engine' => $engine,
            'utm_source' => $utmSource,
            'utm_medium' => $utmMedium,
            'utm_campaign' => $utmCampaign,
        ];
    }

    /** @param array<string, string> $map */
    protected static function match(string $host, array $map): ?string
    {
        foreach ($map as $needle => $name) {
            if (str_contains($host, $needle)) {
                return $name;
            }
        }

        return null;
    }

    protected static function clean(mixed $value, int $max = 100): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
