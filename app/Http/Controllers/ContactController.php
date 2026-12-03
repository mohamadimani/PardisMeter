<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use App\Support\SiteSettings;

class ContactController extends Controller
{
    public function index(string $locale)
    {
        $seo = Seo::make()
            ->title(__('site.contact.title'))
            ->description(__('site.contact.subtitle'))
            ->alternatesForRoute('contact');

        return view('pages.contact', compact('seo'));
    }
}
