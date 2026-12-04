<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Cached, locale-aware accessor for site settings.
 *
 * Values are cached forever and only busted when a setting is saved from the
 * admin panel (see the Settings page / SettingsObserver). Translatable values
 * are stored as {"fa": "...", "en": "..."} and resolved to the active locale.
 */
class SiteSettings
{
    protected const CACHE_KEY = 'site_settings.all';

    protected static ?array $memory = null;

    /** @return array<string, mixed> key => raw value */
    public static function all(): array
    {
        if (static::$memory !== null) {
            return static::$memory;
        }

        return static::$memory = Cache::rememberForever(static::CACHE_KEY, function () {
            // Guard against being called before the table exists (e.g. migrations).
            if (! app()->runningInConsole() || \Illuminate\Support\Facades\Schema::hasTable('settings')) {
                return Setting::query()->get()->keyBy('key')->map->value->toArray();
            }

            return [];
        });
    }

    public static function get(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $all = static::all();

        if (! array_key_exists($key, $all)) {
            return $default;
        }

        $value = $all[$key];

        if (is_array($value) && static::isLocaleMap($value)) {
            $locale = $locale ?: app()->getLocale();

            return $value[$locale]
                ?? $value[Locales::fallback()]
                ?? collect($value)->first(fn ($v) => filled($v))
                ?? $default;
        }

        return $value ?? $default;
    }

    /** Persist a setting and refresh the cache. */
    public static function set(string $key, mixed $value, string $group = 'general', bool $translatable = false): void
    {
        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'is_translatable' => $translatable],
        );

        static::flush();
    }

    public static function flush(): void
    {
        static::$memory = null;
        Cache::forget(static::CACHE_KEY);
    }

    protected static function isLocaleMap(array $value): bool
    {
        if ($value === []) {
            return false;
        }

        /*
         * Settings may still contain translations for a language that has
         * since been removed from config/locales.php (for example, old Urdu
         * and Pashto entries). They are still part of the same locale map:
         * rejecting the whole array would make get() return an array to Blade.
         *
         * Treat an associative array as a locale map when every key looks
         * like a locale code and every value is scalar/null. Resolve it to the
         * active locale or fallback below, regardless of whether that locale
         * is currently enabled.
         */
        foreach ($value as $locale => $translation) {
            if (
                ! is_string($locale)
                || ! preg_match('/^[a-z]{2,3}(?:[-_][a-z]{2})?$/i', $locale)
                || (! is_scalar($translation) && $translation !== null)
            ) {
                return false;
            }
        }

        return true;
    }
}
