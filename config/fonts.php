<?php

/*
|--------------------------------------------------------------------------
| Site fonts (runtime-swappable)
|--------------------------------------------------------------------------
|
| Same idea as config/themes.php: the admin picks a font in the panel and the
| choice is injected into <head> as --font-body / --font-display, which the
| Tailwind `sans` and `display` families read. No rebuild needed.
|
| Two slots are stored separately, because the point of the current design is
| the contrast between them: a geometric face for headings against a calmer one
| for reading.
|
| Every font here is self-hosted under public/fonts and licensed OFL, so
| shipping the files is allowed. Commercial faces (IranSans, IranYekan) are
| deliberately absent: putting their files on a public server is distribution,
| not use.
|
| Google Fonts is not an option — it is unreliable from Iran, the same wall
| that blocks github.com from the host.
|
*/

return [

    'default_body' => 'vazirmatn',

    'default_display' => 'estedad',

    'fonts' => [

        'estedad' => [
            'name' => 'استعداد',
            'family' => 'Estedad',
            'css' => 'css/estedad.css',
            'note' => 'هندسی و مدرن',
        ],

        'vazirmatn' => [
            'name' => 'وزیرمتن',
            'family' => 'Vazirmatn',
            'css' => 'css/vazirmatn.css',
            'note' => 'خوانا و خنثی',
        ],

        'sahel' => [
            'name' => 'ساحل',
            'family' => 'Sahel',
            'css' => 'css/sahel.css',
            'note' => 'رسمی و جدی',
        ],

        'shabnam' => [
            'name' => 'شبنم',
            'family' => 'Shabnam',
            'css' => 'css/shabnam.css',
            'note' => 'نرم، برای متن طولانی',
        ],

        'samim' => [
            'name' => 'صمیم',
            'family' => 'Samim',
            'css' => 'css/samim.css',
            'note' => 'فشرده، در فضای کم جا می‌دهد',
        ],

    ],

];
