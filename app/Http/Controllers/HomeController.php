<?php

namespace App\\Http\\Controllers;

use App\\Support\\Seo;
use App\\Support\\SiteSettings;

class HomeController extends Controller
{
    public function index()
    {
        $siteName = SiteSettings::get('site_name', 'پردیس متر');
        $tagline = SiteSettings::get('site_tagline');

        $seo = Seo::make()
            ->title($siteName . ' | ' . ($tagline ?: 'فرصت‌های سرمایه‌گذاری ملکی'))
            ->description($tagline ?: 'پردیس متر؛ بستری برای معرفی و پیگیری فرصت‌های سرمایه‌گذاری ملکی.')
            ->type('website')
            ->alternatesForRoute('home');

        return view('pages.home', compact('seo'));
    }
}
