<?php

/*
|--------------------------------------------------------------------------
| Supported Locales
|--------------------------------------------------------------------------
|
| Pardis Meter currently publishes three languages only: Persian, English,
| and Arabic. Urdu and Pashto are intentionally removed from the supported
| locale set, routes, language selectors, and translation editor tabs.
|
*/

return [
    'default' => 'fa',
    'fallback' => 'en',
    'x_default' => 'fa',

    'supported' => [
        'fa' => [
            'name' => 'فارسی',
            'english' => 'Persian',
            'dir' => 'rtl',
            'flag' => '🇮🇷',
            'region' => 'IR',
            'hreflang' => 'fa-IR',
            'font' => 'vazir',
            'enabled' => true,
        ],

        'en' => [
            'name' => 'English',
            'english' => 'English',
            'dir' => 'ltr',
            'flag' => '🇬🇧',
            'region' => 'US',
            'hreflang' => 'en',
            'font' => 'inter',
            'enabled' => true,
        ],

        'ar' => [
            'name' => 'العربية',
            'english' => 'Arabic',
            'dir' => 'rtl',
            'flag' => '🇸🇦',
            'region' => 'SA',
            'hreflang' => 'ar',
            'font' => 'vazir',
            'enabled' => true,
        ],
    ],
];
