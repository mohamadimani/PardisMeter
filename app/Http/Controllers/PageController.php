<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\TeamMember;
use App\Support\Locales;
use App\Support\Seo;

class PageController extends Controller
{
    public function show(string $locale, string $slug)
    {
        $page = Page::query()->published()
            ->where("slug->{$locale}", $slug)
            ->firstOrFail();

        $seo = Seo::make()
            ->title($page->getTranslation('meta_title', $locale, false) ?: $page->getTranslation('title', $locale))
            ->description($page->getTranslation('meta_description', $locale, false) ?: $page->getTranslation('excerpt', $locale, false))
            ->keywords($page->getTranslation('meta_keywords', $locale, false))
            ->image($page->og_image ?: $page->featured_image)
            ->noindex(! $page->is_indexable)
            ->canonical($page->canonical_url ?: null)
            ->alternates(collect(Locales::enabledCodes())->mapWithKeys(fn ($l) => [$l => $page->getUrl($l)])->all());

        // Only the About page lists the team; other pages skip the query.
        $team = $page->template === 'about'
            ? TeamMember::query()->active()->orderBy('sort_order')->oldest('id')->get()
            : collect();

        return view('pages.page', compact('page', 'seo', 'team'));
    }
}
