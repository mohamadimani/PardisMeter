<?php

namespace App\Support;

/**
 * Thin, cached accessor around config/locales.php.
 *
 * Everything multilingual in the app funnels through here so switching or
 * adding a language stays a config-only change.
 */
class Locales
{
    /** @return array<string, array> */
    public static function all(): array
    {
        return config('locales.supported', []);
    }

    /** @return array<int, string> e.g. ['fa','en','ur','ps'] */
    public static function codes(): array
    {
        return array_keys(static::all());
    }

    public static function default(): string
    {
        $default = config('locales.default', 'fa');

        return static::isEnabled($default) ? $default : (static::enabledCodes()[0] ?? $default);
    }

    /**
     * Only the locales turned ON. The active set is chosen in the admin panel
     * (Settings → Languages, stored as the `active_locales` setting). When that
     * setting is missing we fall back to the config 'enabled' flag. The
     * configured default is always kept on so the site can never lock itself out.
     *
     * @return array<string, array>
     */
    public static function enabled(): array
    {
        $configDefault = config('locales.default', 'fa');
        $active = static::activeSetting(); // array of codes, or null when unset

        return array_filter(
            static::available(),
            function ($info, $code) use ($configDefault, $active) {
                if ($code === $configDefault) {
                    return true;
                }

                return $active === null || in_array($code, $active, true);
            },
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Locales enabled in source configuration. Disabled languages remain known
     * only to redirect their historical URLs; they do not appear in admin UI.
     */
    public static function available(): array
    {
        $default = config('locales.default', 'fa');

        return array_filter(
            static::all(),
            fn ($info, $code) => $code === $default || ($info['enabled'] ?? true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** The admin-chosen active locales, or null if never configured. */
    protected static function activeSetting(): ?array
    {
        try {
            $raw = SiteSettings::get('active_locales', null);

            if (is_array($raw)) {
                return array_values(array_filter($raw, fn ($c) => static::isSupported((string) $c)));
            }
        } catch (\Throwable) {
            // settings table missing / not booted yet — treat as unset
        }

        return null;
    }

    /** @return array<int, string> enabled locale codes */
    public static function enabledCodes(): array
    {
        return array_keys(static::enabled());
    }

    public static function isEnabled(?string $code): bool
    {
        return $code !== null && array_key_exists($code, static::enabled());
    }

    /**
     * Where visitors of a switched-off language are sent: its configured
     * `replaced_by` if that is on, otherwise the default language.
     */
    public static function replacementFor(string $code): string
    {
        $replacement = config("locales.supported.{$code}.replaced_by");

        return static::isEnabled($replacement) ? $replacement : static::default();
    }

    public static function fallback(): string
    {
        return config('locales.fallback', 'en');
    }

    public static function xDefault(): string
    {
        return config('locales.x_default', static::default());
    }

    public static function isSupported(?string $code): bool
    {
        return $code !== null && array_key_exists($code, static::all());
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    /** @return array meta for a locale (name, dir, flag, region, hreflang, font) */
    public static function get(?string $code = null): array
    {
        $code = $code ?: static::current();

        return static::all()[$code]
            ?? static::all()[static::default()]
            ?? [];
    }

    public static function name(?string $code = null): string
    {
        return static::get($code)['name'] ?? (string) $code;
    }

    public static function direction(?string $code = null): string
    {
        return static::get($code)['dir'] ?? 'rtl';
    }

    public static function isRtl(?string $code = null): bool
    {
        return static::direction($code) === 'rtl';
    }

    public static function flag(?string $code = null): string
    {
        return static::get($code)['flag'] ?? '';
    }

    public static function font(?string $code = null): string
    {
        return static::get($code)['font'] ?? 'vazir';
    }

    /** og:locale value, e.g. fa_IR */
    public static function ogLocale(?string $code = null): string
    {
        $code = $code ?: static::current();
        $region = static::get($code)['region'] ?? null;

        return $region ? "{$code}_{$region}" : $code;
    }

    /** hreflang value, e.g. fa-IR */
    public static function hreflang(?string $code = null): string
    {
        $code = $code ?: static::current();

        return static::get($code)['hreflang'] ?? $code;
    }

    /** All locales except the given/active one (for the language switcher). */
    public static function others(?string $code = null): array
    {
        $code = $code ?: static::current();

        return array_filter(
            static::enabled(),
            fn ($key) => $key !== $code,
            ARRAY_FILTER_USE_KEY
        );
    }
}
