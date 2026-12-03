<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\Locales;
use App\Support\Seo;

class ServiceController extends Controller
{
    public function index(string $locale)
    {
        $services = Service::query()->active()->translatedIn()->orderBy('sort_order')->get();

        $seo = Seo::make()
            ->title(__('site.services.index_title'))
            ->description(__('site.services.index_sub'))
            ->alternatesForRoute('services.index');

        return view('pages.services.index', compact('services', 'seo'));
    }

    public function show(string $locale, string $slug)
    {
        $service = Service::query()->active()
            ->where("slug->{$locale}", $slug)
            ->firstOrFail();

        $others = Service::query()->active()->translatedIn()
            ->where('id', '!=', $service->id)
            ->orderBy('sort_order')->take(3)->get();

        $seo = Seo::make()
            ->title($service->getTranslation('meta_title', $locale, false) ?: $service->getTranslation('title', $locale))
            ->description($service->getTranslation('meta_description', $locale, false) ?: $service->getTranslation('short_description', $locale, false))
            ->image($service->og_image ?: $service->image)
            ->type('article')
            ->noindex(! $service->is_indexable)
            ->alternates(collect(Locales::enabledCodes())->mapWithKeys(fn ($l) => [$l => $service->getUrl($l)])->all());

        $seo->schema([
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service->getTranslation('title', $locale),
            'description' => $service->getTranslation('short_description', $locale, false),
            'url' => $service->getUrl($locale),
        ]);

        return view('pages.services.show', compact('service', 'others', 'seo'));
    }
}
