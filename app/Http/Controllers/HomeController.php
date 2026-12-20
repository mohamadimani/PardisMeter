<?php

namespace App\Http\Controllers;

use App\Models\GalleryImage;
use App\Models\Investment;
use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use App\Models\Testimonial;
use App\Support\Analytics\Stats;
use App\Support\Seo;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        $locale = app()->getLocale();
        $liveVisitors = \Illuminate\Support\Facades\Schema::hasTable('visits')
            ? Stats::liveVisitors(5)
            : 0;
        // Prefer images explicitly assigned to the homepage slider. For
        // existing uploads made while "Gallery" was the default collection,
        // fall back to active main-gallery images when no slider was selected.
        $sliderImages = GalleryImage::query()
            ->active()
            ->collection('slider')
            ->whereNotNull('path')
            ->where('path', '!=', '')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($sliderImages->isEmpty()) {
            $sliderImages = GalleryImage::query()
                ->active()
                ->collection('gallery')
                ->whereNotNull('path')
                ->where('path', '!=', '')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }
        $publishedProjects = RealEstateProject::query()->published();

        $featuredProjects = (clone $publishedProjects)
            ->translatedIn($locale)
            ->withCount(['units as listed_units_count' => fn ($query) => $query->where('is_listed', true)])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->take(6)
            ->get();

        // Prefer dedicated slider images, then the main gallery. If neither
        // has active images, use published project cover photos so the
        // homepage carousel is still populated from existing project content.
        $homepageSlides = $sliderImages->map(fn (GalleryImage $image) => [
            'url' => $image->getUrl(),
            'alt' => $image->altText($locale),
            'title' => $image->getTranslation('title', $locale, false) ?: null,
            'caption' => $image->getTranslation('caption', $locale, false) ?: null,
        ]);

        if ($homepageSlides->isEmpty()) {
            $homepageSlides = $featuredProjects
                ->filter(fn (RealEstateProject $project) => filled($project->cover_image))
                ->take(6)
                ->values()
                ->map(fn (RealEstateProject $project) => [
                    'url' => Storage::disk('public')->url($project->cover_image),
                    'alt' => $project->getTranslation('title', $locale),
                    'title' => $project->getTranslation('title', $locale, false) ?: null,
                    'caption' => $project->getTranslation('short_description', $locale, false) ?: null,
                ]);
        }

        // Preserve the exact number of available images. Only use one branded
        // placeholder when no slider, gallery, or project-cover image exists.
        if ($homepageSlides->isEmpty()) {
            $homepageSlides->push([
                'url' => asset('images/homepage-slider-fallback.svg'),
                'alt' => match ($locale) {
                    'ar' => 'مشاريع پردیس متر العقارية',
                    'en' => 'Pardis Meter property projects',
                    default => 'پروژه‌های ملکی پردیس متر',
                },
                'title' => match ($locale) {
                    'ar' => 'اكتشف المشاريع العقارية',
                    'en' => 'Explore property projects',
                    default => 'پروژه‌های ملکی را ببینید',
                },
                'caption' => match ($locale) {
                    'ar' => 'معلومات أوضح، واختيار أسهل',
                    'en' => 'Clearer information. Better choices.',
                    default => 'اطلاعات روشن‌تر، انتخاب آگاهانه‌تر',
                },
            ]);
        }

        $homepageSlides = $homepageSlides->values();

        // Live catalogue counts only; no hard-coded marketing figures.
        $projectStats = [
            'projects' => (clone $publishedProjects)->count(),
            'active_projects' => (clone $publishedProjects)->where('investment_status', 'open')->count(),
            'units' => PropertyUnit::query()
                ->where('is_listed', true)
                ->whereHas('realEstateProject', fn ($query) => $query->published())
                ->count(),
            'under_construction' => (clone $publishedProjects)->where('status', 'under_construction')->count(),
            'completed' => (clone $publishedProjects)->where('status', 'completed')->count(),
        ];

        // Homepage calculator: only published projects accepting investment with a registered base price.
        $calculatorSourceProjects = (clone $publishedProjects)
            ->translatedIn($locale)
            ->where('investment_status', 'open')
            ->where('base_price_per_meter', '>', 0)
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->get(['id', 'title', 'slug', 'base_price_per_meter', 'min_investment_amount', 'investable_area']);

        $paidAreasByProject = collect();
        if ($calculatorSourceProjects->isNotEmpty()) {
            $paidAreasByProject = Investment::query()
                ->whereIn('real_estate_project_id', $calculatorSourceProjects->pluck('id'))
                ->where('status', Investment::STATUS_PAID)
                ->selectRaw('real_estate_project_id, SUM(area) as paid_area')
                ->groupBy('real_estate_project_id')
                ->pluck('paid_area', 'real_estate_project_id');
        }

        $calculatorProjects = $calculatorSourceProjects
            ->map(function (RealEstateProject $project) use ($locale, $paidAreasByProject) {
                $limit = (float) $project->investable_area;
                $remainingArea = $limit > 0
                    ? round(max(0, $limit - (float) $paidAreasByProject->get($project->id, 0)), 2)
                    : null;

                return [
                    'id' => $project->id,
                    'title' => $project->getTranslation('title', $locale),
                    'pricePerMeter' => (int) $project->pricePerMeterForFloor(null),
                    'minimumAmount' => (int) ($project->min_investment_amount ?? 0),
                    'remainingArea' => $remainingArea,
                    'url' => $project->getUrl($locale),
                ];
            })
            ->filter(fn (array $project) => $project['remainingArea'] === null || $project['remainingArea'] > 0)
            ->values();

        $testimonials = \Illuminate\Support\Facades\Schema::hasTable('testimonials')
            ? Testimonial::query()
                ->where('is_active', true)
                ->whereNotNull('quote')
                ->orderBy('sort_order')
                ->orderByDesc('created_at')
                ->take(6)
                ->get()
            : collect();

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

        return view('pages.home', compact('seo', 'featuredProjects', 'projectStats', 'homepageSlides', 'liveVisitors', 'testimonials', 'calculatorProjects'));
    }
}
