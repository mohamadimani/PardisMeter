<?php

namespace App\Support;

/**
 * Runtime colour-theme resolver. The active theme (chosen in the admin panel and
 * stored as the `site_theme` setting) is turned into CSS variables that override
 * the `brand` Tailwind palette — so switching themes re-colours the whole site
 * instantly, with no asset rebuild. Falls back safely to the config default.
 */
class Themes
{
    /** @return array<string, array> */
    public static function all(): array
    {
        return config('themes.themes', []);
    }

    public static function default(): string
    {
        $default = config('themes.default', 'bamboo');

        return isset(static::all()[$default]) ? $default : (array_key_first(static::all()) ?? 'bamboo');
    }

    /** The admin-selected theme key, or the default when unset/invalid. */
    public static function activeKey(): string
    {
        try {
            $key = SiteSettings::get('site_theme');

            if (is_string($key) && isset(static::all()[$key])) {
                return $key;
            }
        } catch (\Throwable) {
            // settings not available yet
        }

        return static::default();
    }

    /** @return array meta for the active theme (name, swatch, shades) */
    public static function active(): array
    {
        return static::all()[static::activeKey()] ?? [];
    }

    /** ":root { --brand-50: R G B; ... }" body for the active theme. */
    public static function cssVariables(): string
    {
        $out = '';

        foreach (static::active()['shades'] ?? [] as $shade => $rgb) {
            $out .= "--brand-{$shade}:{$rgb};";
        }

        return $out;
    }

    /** Primary colour (brand-600) hex — used for the theme-color meta tag. */
    public static function primaryHex(): string
    {
        return static::active()['swatch'] ?? '#16a34a';
    }

    /** [key => name] for the admin picker. */
    public static function options(): array
    {
        return array_map(fn ($t) => $t['name'] ?? '', static::all());
    }
}
