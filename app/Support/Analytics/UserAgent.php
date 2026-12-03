<?php

namespace App\Support\Analytics;

/**
 * Reads a User-Agent string into browser, platform, device type and bot flag.
 *
 * Hand-rolled rather than a package: the host cannot reach github.com, so
 * composer does not run there and every dependency has to be uploaded by hand.
 * The rules below cover what actually shows up in this site's logs.
 *
 * Nothing here is authoritative — a user agent is a string the client chooses.
 * A crawler pretending to be Chrome passes every check in this file. That is
 * exactly why Visit::is_human_verified exists and is set by the beacon instead.
 */
class UserAgent
{
    /**
     * Named crawlers, checked before the generic patterns so the dashboard can
     * say "Googlebot" instead of just "bot". Order matters: more specific
     * strings first, because several contain the others.
     *
     * @var array<string, string> needle (lowercase) => display name
     */
    protected const BOTS = [
        'googlebot-image' => 'Googlebot Image',
        'googlebot-news' => 'Googlebot News',
        'googlebot-video' => 'Googlebot Video',
        'storebot-google' => 'Google StoreBot',
        'google-inspectiontool' => 'Google Inspection',
        'adsbot-google' => 'AdsBot Google',
        'mediapartners-google' => 'AdSense',
        'googlebot' => 'Googlebot',
        'bingbot' => 'Bingbot',
        'adidxbot' => 'Bing AdIdx',
        'yandexbot' => 'YandexBot',
        'yandeximages' => 'Yandex Images',
        'duckduckbot' => 'DuckDuckBot',
        'baiduspider' => 'Baiduspider',
        'slurp' => 'Yahoo Slurp',
        'applebot' => 'Applebot',
        'petalbot' => 'PetalBot',
        'seznambot' => 'SeznamBot',

        // SEO / marketing crawlers — usually the bulk of "traffic" on a small
        // site, and the reason raw hit counts look flattering.
        'ahrefsbot' => 'AhrefsBot',
        'semrushbot' => 'SemrushBot',
        'mj12bot' => 'Majestic',
        'dotbot' => 'DotBot',
        'blexbot' => 'BLEXBot',
        'dataforseobot' => 'DataForSeo',
        'barkrowler' => 'Barkrowler',
        'serpstatbot' => 'Serpstat',
        'zoominfobot' => 'ZoomInfo',

        // Social link unfurlers — these fire when someone shares a link, so
        // they are worth seeing separately from search crawlers.
        'facebookexternalhit' => 'Facebook',
        'facebookcatalog' => 'Facebook Catalog',
        'twitterbot' => 'Twitterbot',
        'telegrambot' => 'TelegramBot',
        'whatsapp' => 'WhatsApp',
        'linkedinbot' => 'LinkedInBot',
        'slackbot' => 'Slackbot',
        'discordbot' => 'Discordbot',
        'skypeuripreview' => 'Skype',
        'pinterestbot' => 'Pinterest',

        // AI crawlers
        'gptbot' => 'GPTBot',
        'oai-searchbot' => 'OpenAI Search',
        'chatgpt-user' => 'ChatGPT',
        'claudebot' => 'ClaudeBot',
        'claude-web' => 'Claude',
        'anthropic-ai' => 'Anthropic',
        'perplexitybot' => 'PerplexityBot',
        'ccbot' => 'CCBot',
        'bytespider' => 'ByteSpider',
        'amazonbot' => 'Amazonbot',
        'google-extended' => 'Google Extended',

        // Monitoring and tooling
        'uptimerobot' => 'UptimeRobot',
        'pingdom' => 'Pingdom',
        'statuscake' => 'StatusCake',
        'lighthouse' => 'Lighthouse',
        'gtmetrix' => 'GTmetrix',
        'pagespeed' => 'PageSpeed',
        'archive.org_bot' => 'Internet Archive',
        'ia_archiver' => 'Alexa Archiver',
    ];

    /**
     * Generic markers for everything unnamed: scripts, scrapers, libraries and
     * vulnerability scanners. Deliberately broad — on a small brochure site a
     * false positive costs a stat, a false negative flatters the numbers.
     */
    protected const BOT_PATTERNS = [
        'bot', 'crawler', 'crawl', 'spider', 'scraper', 'archiver',
        'curl', 'wget', 'python-requests', 'python-urllib', 'aiohttp', 'httpx',
        'go-http-client', 'java/', 'okhttp', 'axios', 'guzzle', 'libwww',
        'headlesschrome', 'phantomjs', 'puppeteer', 'playwright', 'selenium',
        'httpclient', 'apache-httpclient', 'postman', 'insomnia',
        'nikto', 'sqlmap', 'nmap', 'masscan', 'zgrab', 'censys', 'shodan',
        'feedfetcher', 'rss', 'monitoring', 'validator', 'preview', 'fetcher',
    ];

    /** @var array<string, string> needle => browser name. Order matters. */
    protected const BROWSERS = [
        // Edge and Opera both carry "Chrome" in their UA, so they come first.
        'edg/' => 'Edge',
        'edga/' => 'Edge',
        'edgios/' => 'Edge',
        'opr/' => 'Opera',
        'opera' => 'Opera',
        'samsungbrowser' => 'Samsung Internet',
        'ucbrowser' => 'UC Browser',
        'yabrowser' => 'Yandex Browser',
        'brave' => 'Brave',
        'vivaldi' => 'Vivaldi',
        'firefox' => 'Firefox',
        'fxios' => 'Firefox',
        'chrome' => 'Chrome',
        'crios' => 'Chrome',
        'safari' => 'Safari',
        'msie' => 'Internet Explorer',
        'trident' => 'Internet Explorer',
    ];

    /** @var array<string, string> needle => platform. Order matters. */
    protected const PLATFORMS = [
        'windows nt 10' => 'Windows 10/11',
        'windows nt 6.3' => 'Windows 8.1',
        'windows nt 6.1' => 'Windows 7',
        'windows phone' => 'Windows Phone',
        'windows' => 'Windows',
        'android' => 'Android',
        'iphone' => 'iOS',
        'ipad' => 'iPadOS',
        'ipod' => 'iOS',
        'mac os x' => 'macOS',
        'macintosh' => 'macOS',
        'cros' => 'ChromeOS',
        'ubuntu' => 'Ubuntu',
        'debian' => 'Debian',
        'fedora' => 'Fedora',
        'linux' => 'Linux',
    ];

    public function __construct(protected string $raw)
    {
    }

    public static function parse(?string $userAgent): self
    {
        return new self(mb_strtolower(trim((string) $userAgent)));
    }

    /** @return array{is_bot:bool, bot_name:?string, device_type:string, browser:?string, browser_version:?string, platform:?string} */
    public function toArray(): array
    {
        $botName = $this->botName();

        return [
            'is_bot' => $botName !== null,
            'bot_name' => $botName,
            'device_type' => $botName !== null ? 'bot' : $this->deviceType(),
            'browser' => $botName !== null ? null : $this->browser(),
            'browser_version' => $botName !== null ? null : $this->browserVersion(),
            'platform' => $botName !== null ? null : $this->platform(),
        ];
    }

    public function botName(): ?string
    {
        if ($this->raw === '') {
            // No user agent at all is not a browser. Every real one sends it.
            return 'Unknown';
        }

        foreach (self::BOTS as $needle => $name) {
            if (str_contains($this->raw, $needle)) {
                return $name;
            }
        }

        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($this->raw, $pattern)) {
                return 'Other';
            }
        }

        return null;
    }

    public function deviceType(): string
    {
        // Tablets first: an Android tablet's UA contains "android" but omits
        // "mobile", and iPad has its own marker.
        if (str_contains($this->raw, 'ipad')
            || str_contains($this->raw, 'tablet')
            || (str_contains($this->raw, 'android') && ! str_contains($this->raw, 'mobile'))) {
            return 'tablet';
        }

        if (str_contains($this->raw, 'mobile')
            || str_contains($this->raw, 'iphone')
            || str_contains($this->raw, 'ipod')
            || str_contains($this->raw, 'android')
            || str_contains($this->raw, 'windows phone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    public function browser(): ?string
    {
        foreach (self::BROWSERS as $needle => $name) {
            if (str_contains($this->raw, $needle)) {
                return $name;
            }
        }

        return null;
    }

    public function browserVersion(): ?string
    {
        $markers = ['edg/', 'opr/', 'firefox/', 'fxios/', 'crios/', 'chrome/', 'version/', 'msie '];

        foreach ($markers as $marker) {
            if (preg_match('~' . preg_quote($marker, '~') . '([0-9]+(?:\.[0-9]+)?)~', $this->raw, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    public function platform(): ?string
    {
        foreach (self::PLATFORMS as $needle => $name) {
            if (str_contains($this->raw, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
