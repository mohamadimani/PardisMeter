<?php

/*
|--------------------------------------------------------------------------
| Supported Locales (Multilingual Configuration)
|--------------------------------------------------------------------------
|
| This file drives the whole multilingual layer of the site: the URL locale
| prefix, the language switcher, <html dir>, hreflang alternates and the
| translatable model fields. To add or change a language you only edit here.
|
| TO TURN A LANGUAGE OFF: set its 'enabled' => false below. It then disappears
| from the language switcher, hreflang, the sitemap and the auto redirect, and
| visiting its URL redirects to the default language. Its content stays in the
| database and is still editable in the admin, so re-enabling brings it back.
| (The default language can't be disabled — that would lock the site out.)
|
*/

return [

    // The primary/default locale (also matches APP_LOCALE in .env).
    'default' => 'fa',

    // Used when a translation is missing for the active locale.
    'fallback' => 'en',

    // Which locale answers the hreflang="x-default" alternate.
    'x_default' => 'fa',

    /*
    | Every supported locale. Order here = order in the language switcher.
    |
    |  name     => label shown in the UI (native)
    |  english  => English name (admin / debugging)
    |  dir      => 'rtl' or 'ltr' (drives <html dir> and body classes)
    |  flag     => emoji flag for the switcher
    |  region   => used to build og:locale (e.g. fa + IR => fa_IR)
    |  hreflang => value emitted in <link rel="alternate" hreflang="...">
    |  font     => which self-hosted font stack to load ('vazir' | 'inter')
    |  enabled  => false to hide the language everywhere (see note above)
    |  replaced_by => when this language is switched off, its old URLs answer
    |                with a 301 to the same page in this language (falls back
    |                to the default language if that one is off too)
    */
    'supported' => [

        'fa' => [
            'name'     => 'فارسی',
            'english'  => 'Persian',
            'dir'      => 'rtl',
            'flag'     => '🇮🇷',
            'region'   => 'IR',
            'hreflang' => 'fa-IR',
            'font'     => 'vazir',
            'enabled'  => true,
        ],

        'en' => [
            'name'     => 'English',
            'english'  => 'English',
            'dir'      => 'ltr',
            'flag'     => '🇬🇧',
            'region'   => 'US',
            'hreflang' => 'en',
            'font'     => 'inter',
            'enabled'  => true,
        ],

        'ar' => [
            'name'     => 'العربية',
            'english'  => 'Arabic',
            'dir'      => 'rtl',
            'flag'     => '🇸🇦',
            'region'   => 'SA',
            'hreflang' => 'ar',
            'font'     => 'vazir',
            'enabled'  => true,
            'replaced_by' => 'en',
        ],

        'ur' => [
            'name'     => 'اردو',
            'english'  => 'Urdu',
            'dir'      => 'rtl',
            'flag'     => '🇵🇰',
            'region'   => 'PK',
            'hreflang' => 'ur-PK',
            'font'     => 'vazir',
            'enabled'  => false,
            'replaced_by' => 'en',
        ],

        'ps' => [
            'name'     => 'پښتو',
            'english'  => 'Pashto',
            'dir'      => 'rtl',
            'flag'     => '🇦🇫',
            'region'   => 'AF',
            'hreflang' => 'ps-AF',
            'font'     => 'vazir',
            'enabled'  => false,
            'replaced_by' => 'fa',
        ],

    ],

];
