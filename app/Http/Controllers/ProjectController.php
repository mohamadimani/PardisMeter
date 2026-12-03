<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Locales;
use App\Support\Seo;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, string $locale)
    {
        $query = Project::query()->active()->translatedIn();

        // Categories that actually have projects, for the filter bar.
        $categories = (clone $query)->whereNotNull('category')
            ->distinct()->pluck('category')->all();

        $active = $request->query('cat');
        if ($active && in_array($active, $categories, true)) {
            $query->category($active);
        } else {
            $active = null;
        }

        $projects = $query->orderBy('sort_order')->latest('completed_at')->get();

        $seo = Seo::make()
            ->title(__('site.projects.index_title'))
            ->description(__('site.projects.index_sub'))
            ->alternatesForRoute('projects.index');

        return view('pages.projects.index', compact('projects', 'categories', 'active', 'seo'));
    }

    public function show(string $locale, string $slug)
    {
        $project = Project::query()->active()
            ->where("slug->{$locale}", $slug)
            ->firstOrFail();

        $others = Project::query()->active()->translatedIn()
            ->where('id', '!=', $project->id)
            ->orderBy('sort_order')->take(3)->get();

        $seo = Seo::make()
            ->title($project->getTranslation('meta_title', $locale, false) ?: $project->getTranslation('title', $locale))
            ->description($project->getTranslation('meta_description', $locale, false) ?: $project->getTranslation('short_description', $locale, false))
            ->image($project->og_image ?: $project->image)
            ->type('article')
            ->noindex(! $project->is_indexable)
            ->alternates(collect(Locales::enabledCodes())->mapWithKeys(fn ($l) => [$l => $project->getUrl($l)])->all());

        $seo->schema(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $project->getTranslation('title', $locale),
            'description' => $project->getTranslation('short_description', $locale, false),
            'url' => $project->getUrl($locale),
            'dateCreated' => $project->completed_at?->toDateString(),
            'keywords' => $project->tech ? implode(', ', $project->tech) : null,
        ]));

        return view('pages.projects.show', compact('project', 'others', 'seo'));
    }
}
