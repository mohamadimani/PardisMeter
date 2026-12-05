<?php

namespace App\Http\Controllers;

use App\Models\GalleryImage;
use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use App\Support\Seo;

class HomeController extends Controller
{
    public function index()
    {
        $locale = app()->getLocale();
        $sliderImages = GalleryImage::query()
            ->active()
            ->collection('slider')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $publishedProjects = RealEstateProject::query()->published();

        // Do not filter out a published project just because one locale is
        // missing a translation. The model resolves the configured fallback.
        $featuredProjects = (clone $publishedProjects)
            ->withCount(['units as listed_units_count' => fn ($query) => $query->where('is_listed', true)])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->take(3)
            ->get();

        // Live catalogue counts only; no hard-coded marketing figures.
        $projectStats = [
            'projects' => (clone $publishedProjects)->count(),
            'units' => PropertyUnit::query()
                ->where('is_listed', true)
                ->whereHas('realEstateProject', fn ($query) => $query->published())
                ->count(),
            'under_construction' => (clone $publishedProjects)->where('status', 'under_construction')->count(),
            'completed' => (clone $publishedProjects)->where('status', 'completed')->count(),
        ];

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

        return view('pages.home', compact('seo', 'featuredProjects', 'projectStats', 'sliderImages'));
    }
}
