<?php

namespace App\Http\Controllers;

use App\Support\Seo;

class QuoteController extends Controller
{
    public function index(string $locale)
    {
        $seo = Seo::make()
            ->title(__('site.quote.title'))
            ->description(__('site.quote.subtitle'))
            ->alternatesForRoute('quote');

        return view('pages.quote', compact('seo'));
    }
}
