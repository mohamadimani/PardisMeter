<?php

namespace App\Http\Controllers;

use App\Models\RealEstateProject;
use App\Support\Locales;
use App\Support\Seo;

class RealEstateController extends Controller
{
    public function index(string $locale)
    {
        $projects = RealEstateProject::query()
            ->published()
            // Keep published catalogue entries visible when a translation is
            // missing; getTranslation() falls back to the configured locale.
            ->withCount(['units as listed_units_count' => fn ($query) => $query->where('is_listed', true)])
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->get();

        $seo = Seo::make()
            ->title($locale === 'fa' ? 'پروژه‌های ملکی | پردیس متر' : ($locale === 'ar' ? 'المشاريع العقارية | پردیس متر' : 'Property Projects | Pardis Meter'))
            ->description($locale === 'fa'
                ? 'معرفی پروژه‌های ملکی پردیس متر، مشخصات ساختمان‌ها و اطلاعات واحدهای قابل ارائه.'
                : ($locale === 'ar'
                    ? 'تعرف على مشاريع پردیس متر العقارية ومواصفات المباني والوحدات المعروضة.'
                    : 'Explore Pardis Meter property projects, building details, and listed units.'))
            ->alternatesForRoute('projects.index');

        return view('pages.projects.index', compact('projects', 'seo'));
    }

    public function show(string $locale, string $slug)
    {
        $project = RealEstateProject::query()
            ->published()
            ->where("slug->{$locale}", $slug)
            ->with(['units' => fn ($query) => $query
                ->where('is_listed', true)
                ->orderBy('sort_order')
                ->orderBy('floor')
                ->orderBy('unit_number')])
            ->firstOrFail();

        $alternates = collect(Locales::enabledCodes())
            ->filter(fn (string $code) => $project->hasSlugIn($code))
            ->mapWithKeys(fn (string $code) => [$code => $project->getUrl($code)])
            ->all();

        $seo = Seo::make()
            ->title($project->getTranslation('meta_title', $locale, false)
                ?: $project->getTranslation('title', $locale))
            ->description($project->getTranslation('meta_description', $locale, false)
                ?: $project->getTranslation('short_description', $locale, false))
            ->image($project->og_image ?: $project->cover_image)
            ->type('article')
            ->noindex(! $project->is_indexable)
            ->alternates($alternates);

        $seo->schema(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Place',
            'name' => $project->getTranslation('title', $locale),
            'description' => $project->getTranslation('short_description', $locale, false),
            'url' => $project->getUrl($locale),
            'address' => $project->getTranslation('address', $locale, false),
        ]));

        return view('pages.projects.show', compact('project', 'seo', 'locale'));
    }
}
