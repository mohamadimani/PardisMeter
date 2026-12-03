<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\GalleryImage;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\Seo;
use App\Support\SiteSettings;

class HomeController extends Controller
{
    public function index()
    {
        // with(category): the article cards print the category name, which was one
        // extra query per card.
        $featured = Article::query()->with('category')->published()->translatedIn()->featured()
            ->latest('published_at')->take(3)->get();

        $latest = Article::query()->with('category')->published()->translatedIn()
            ->when($featured->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $featured->pluck('id')))
            ->latest('published_at')->take(6)->get();

        $services = Service::query()->active()->translatedIn()->featured()->orderBy('sort_order')->take(6)->get();

        $projects = Project::query()->active()->translatedIn()->featured()
            ->orderBy('sort_order')->latest('completed_at')->take(3)->get();

        // Placed just before the closing call to action: the visitor reads that
        // someone else was happy, and the button is the next thing they see.
        $testimonials = Testimonial::query()->active()
            ->with("project")->orderBy("sort_order")->latest("id")->take(6)->get();

        // For the hero badge: a real number from the portfolio.
        $projectCount = Project::query()->active()->count();

        $aboutPage = Page::query()->published()->where('template', 'about')->first();

        $gallery = GalleryImage::query()->active()->collection('slider')
            ->orderBy('sort_order')->take(8)->get();

        $seo = Seo::make()
            // Brand alone is far too short for a title and shares nothing with
            // the H1. Pairing it with the tagline gives a real sentence that
            // matches the heading a visitor actually sees.
            ->title(trim(SiteSettings::get('site_name', config('app.name'))
                . ' | '
                . (SiteSettings::get('site_tagline') ?: __('site.home.tagline_default'))))
            ->description(SiteSettings::get('site_tagline') ?: SiteSettings::get('default_meta_description'))
            ->type('website')
            ->alternatesForRoute('home');

        return view('pages.home', compact('featured', 'latest', 'services', 'projects', 'testimonials', 'aboutPage', 'gallery', 'projectCount', 'seo'));
    }
}
