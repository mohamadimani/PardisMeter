<?php

namespace App\Http\Controllers;

use App\Models\RealEstateProject;
use App\Support\Seo;

class HomeController extends Controller
{
    public function index()
    {
        $locale = app()->getLocale();

        // Prefer projects curated for the homepage, but never leave the public
        // landing page empty merely because no project has been marked featured.
        $featuredProjects = RealEstateProject::query()
            ->published()
            ->translatedIn($locale)
            ->withCount(['units as listed_units_count' => fn ($query) => $query->where('is_listed', true)])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->take(3)
            ->get();

        $seo = Seo::make()
            ->title(match ($locale) {
                'ar' => 'پردیس متر | استكشف المشاريع العقارية',
                'en' => 'Pardis Meter | Explore Property Projects',
                default => 'پردیس متر | معرفی و بررسی پروژه‌های ملکی',
            })
            ->description(match ($locale) {
                'ar' => 'استكشف المشاريع العقارية ومواصفات المباني والوحدات المعروضة في پردیس متر.',
                'en' => 'Explore property projects, building specifications, and listed units on Pardis Meter.',
                default => 'پروژه‌های ملکی، مشخصات ساختمان‌ها و واحدهای معرفی‌شده را در پردیس متر بررسی کنید.',
            })
            ->type('website')
            ->alternatesForRoute('home');

        return view('pages.home', compact('seo', 'featuredProjects'));
    }
}
