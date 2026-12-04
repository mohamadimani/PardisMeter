<?php

namespace App\Http\Controllers;

use App\Models\RealEstateProject;
use App\Support\Seo;

class HomeController extends Controller
{
    public function index()
    {
        $locale = app()->getLocale();

        $featuredProjects = RealEstateProject::query()
            ->published()
            ->featured()
            ->translatedIn($locale)
            ->withCount(['units as listed_units_count' => fn ($query) => $query->where('is_listed', true)])
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->take(3)
            ->get();

        $seo = Seo::make()
            ->title('پردیس متر | معرفی پروژه‌های ملکی')
            ->description('مشخصات پروژه‌های ملکی، ساختمان‌ها و واحدهای قابل معرفی را در پردیس متر بررسی کنید.')
            ->type('website')
            ->alternatesForRoute('home');

        return view('pages.home', compact('seo', 'featuredProjects'));
    }
}
