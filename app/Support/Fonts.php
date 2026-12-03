<?php

namespace App\Support;

/**
 * Runtime font resolver — the typography twin of App\Support\Themes.
 *
 * The two admin-chosen fonts (`site_font_body`, `site_font_display`) become
 * --font-body / --font-display in <head>, which the Tailwind `sans` and
 * `display` families read. Switching a font re-types the whole site with no
 * asset rebuild, exactly like switching a colour theme.
 */
class Fonts
{
    public const BODY_KEY = 'site_font_body';

    public const DISPLAY_KEY = 'site_font_display';

    /** @return array<string, array{name: string, family: string, css: string, note: string}> */
    public static function all(): array
    {
        return config('fonts.fonts', []);
    }

    public static function defaultBody(): string
    {
        return static::validKey(config('fonts.default_body'));
    }

    public static function defaultDisplay(): string
    {
        return static::validKey(config('fonts.default_display'));
    }

    /** The admin-selected body font, or the default when unset/invalid. */
    public static function activeBodyKey(): string
    {
        return static::settingOr(static::BODY_KEY, static::defaultBody());
    }

    /** The admin-selected heading font, or the default when unset/invalid. */
    public static function activeDisplayKey(): string
    {
        return static::settingOr(static::DISPLAY_KEY, static::defaultDisplay());
    }

    /**
     * The stylesheets to load, de-duplicated.
     *
     * Body and headings often share one family; loading its @font-face block
     * twice would be wasted bytes on every page.
     *
     * @return array<int, string>
     */
    public static function stylesheets(): array
    {
        return collect([static::activeBodyKey(), static::activeDisplayKey()])
            ->map(fn (string $key): ?string => static::all()[$key]['css'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** ":root { --font-body: ...; --font-display: ... }" body. */
    public static function cssVariables(): string
    {
        return '--font-body:' . static::familyStack(static::activeBodyKey()) . ';'
            . '--font-display:' . static::familyStack(static::activeDisplayKey()) . ';';
    }

    /** [key => name] for the admin picker. */
    public static function options(): array
    {
        return array_map(fn (array $f): string => $f['name'] ?? '', static::all());
    }

    /** The CSS font stack for one key, with system fallbacks behind it. */
    public static function familyStack(string $key): string
    {
        $family = static::all()[$key]['family'] ?? 'Vazirmatn';

        return "'{$family}', ui-sans-serif, system-ui, sans-serif";
    }

    private static function validKey(mixed $key): string
    {
        return (is_string($key) && isset(static::all()[$key]))
            ? $key
            : (array_key_first(static::all()) ?? 'vazirmatn');
    }

    private static function settingOr(string $settingKey, string $fallback): string
    {
        try {
            $key = SiteSettings::get($settingKey);

            if (is_string($key) && isset(static::all()[$key])) {
                return $key;
            }
        } catch (\Throwable) {
            // Settings table not available yet (fresh install, migrations).
        }

        return $fallback;
    }
}
