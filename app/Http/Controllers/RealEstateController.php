<?php

namespace App\Http\Controllers;

use App\Models\PropertyUnit;
use App\Models\RealEstateProject;
use App\Support\Locales;
use App\Support\Seo;

class RealEstateController extends Controller
{
    public function index(string $locale)
    {
        $request = request();
        $sortKeys = ['newest', 'price_low', 'price_high', 'profit_high'];

        $status = (string) $request->query('status', 'all');
        $status = in_array($status, ['open', 'coming_soon', 'closed'], true) ? $status : 'all';
        $sort = (string) $request->query('sort', 'newest');
        $sort = in_array($sort, $sortKeys, true) ? $sort : 'newest';

        $published = fn () => RealEstateProject::query()->published()->translatedIn($locale);

        // Options for the filter controls come only from projects that are actually published.
        $cities = $published()->whereNotNull('city')->where('city', '!=', '')
            ->distinct()->orderBy('city')->pluck('city')->values()->all();
        $types = array_values(array_intersect(
            ['residential', 'commercial', 'office', 'mixed'],
            $published()->whereNotNull('property_type')->distinct()->pluck('property_type')->all()
        ));
        $stages = array_values(array_intersect(
            ['planning', 'under_construction', 'completed', 'paused'],
            $published()->whereNotNull('status')->distinct()->pluck('status')->all()
        ));

        $filters = [
            'q' => trim(mb_substr((string) $request->query('q', ''), 0, 60)),
            'type' => in_array($request->query('type'), $types, true) ? $request->query('type') : null,
            'city' => in_array($request->query('city'), $cities, true) ? $request->query('city') : null,
            'stage' => in_array($request->query('stage'), $stages, true) ? $request->query('stage') : null,
        ];

        $applyFilters = function ($query) use ($filters, $locale) {
            if ($filters['q'] !== '') {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $query->where(function ($inner) use ($like, $locale) {
                    $inner->where("title->{$locale}", 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('neighborhood', 'like', $like)
                        ->orWhere('province', 'like', $like);
                });
            }

            if ($filters['type']) {
                $query->where('property_type', $filters['type']);
            }

            if ($filters['city']) {
                $query->where('city', $filters['city']);
            }

            if ($filters['stage']) {
                $query->where('status', $filters['stage']);
            }

            return $query;
        };

        // Counts shown on the status tabs respect the other filters, so each tab tells the truth about what it would show.
        $statusCounts = $applyFilters($published())
            ->selectRaw('investment_status, COUNT(*) as aggregate')
            ->groupBy('investment_status')
            ->pluck('aggregate', 'investment_status')
            ->map(fn ($count) => (int) $count)
            ->all();

        $projectsQuery = $applyFilters($published())
            ->withCount(['units as listed_units_count' => fn ($query) => $query->where('is_listed', true)]);

        if ($status !== 'all') {
            $projectsQuery->where('investment_status', $status);
        }

        match ($sort) {
            'price_low' => $projectsQuery->orderByRaw('CASE WHEN base_price_per_meter IS NULL OR base_price_per_meter = 0 THEN 1 ELSE 0 END')->orderBy('base_price_per_meter'),
            'price_high' => $projectsQuery->orderByRaw('CASE WHEN base_price_per_meter IS NULL OR base_price_per_meter = 0 THEN 1 ELSE 0 END')->orderByDesc('base_price_per_meter'),
            'profit_high' => $projectsQuery
                ->orderByRaw('CASE WHEN base_price_per_meter > 0 AND similar_area_price_per_meter IS NOT NULL THEN 0 ELSE 1 END')
                ->orderByRaw('CASE WHEN base_price_per_meter > 0 AND similar_area_price_per_meter IS NOT NULL THEN ((similar_area_price_per_meter - base_price_per_meter) * 1.0 / base_price_per_meter) ELSE -1 END DESC'),
            default => $projectsQuery->latest('created_at'),
        };

        $projects = $projectsQuery->get();

        // Live catalogue figures for the page header (no hard-coded numbers).
        $catalogue = [
            'projects' => $published()->count(),
            'open' => $published()->where('investment_status', 'open')->count(),
            'units' => PropertyUnit::query()
                ->where('is_listed', true)
                ->whereHas('realEstateProject', fn ($query) => $query->published())
                ->count(),
        ];

        $seo = Seo::make()
            ->title($locale === 'fa' ? 'پروژه‌های ملکی | پردیس متر' : ($locale === 'ar' ? 'المشاريع العقارية | پردیس متر' : 'Property Projects | Pardis Meter'))
            ->description($locale === 'fa'
                ? 'معرفی پروژه‌های ملکی پردیس متر، مشخصات ساختمان‌ها و اطلاعات واحدهای قابل ارائه.'
                : ($locale === 'ar'
                    ? 'تعرف على مشاريع پردیس متر العقارية ومواصفات المباني والوحدات المعروضة.'
                    : 'Explore Pardis Meter property projects, building details, and listed units.'))
            ->alternatesForRoute('projects.index');

        return view('pages.projects.index', compact(
            'projects', 'seo', 'status', 'sort', 'filters', 'cities', 'types', 'stages', 'statusCounts', 'catalogue'
        ));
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
