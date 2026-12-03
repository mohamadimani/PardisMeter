@extends('layouts.app')

@php
    use App\Support\SiteSettings;
    $locale = app()->getLocale();
    $siteName = SiteSettings::get('site_name', config('app.name'));

    // [label, description, url, icon path (heroicons outline)]
    $tiles = array_values(array_filter([
        [__('site.app.tile_projects'), __('site.app.tile_projects_desc'), route('projects.index', ['locale' => $locale]),
            'M4 6a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm9 0a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2V6zM4 15a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2v-3zm9 0a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2v-3z'],
        [__('site.app.tile_pricing'), __('site.app.tile_pricing_desc'), route('pricing', ['locale' => $locale]),
            'M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
        [__('site.app.tile_quote'), __('site.app.tile_quote_desc'), route('quote', ['locale' => $locale]),
            'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        [__('site.app.tile_contact'), __('site.app.tile_contact_desc'), route('contact', ['locale' => $locale]),
            'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
        $aboutUrl ? [__('site.app.tile_about'), __('site.app.tile_about_desc'), $aboutUrl,
            'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'] : null,
        [__('site.app.tile_articles'), __('site.app.tile_articles_desc'), route('articles.index', ['locale' => $locale]),
            'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z'],
    ]));
@endphp

@section('content')
    <section class="bg-brand-700 text-white">
        <div class="container-site flex items-center gap-4 py-8">
            <img src="{{ asset('images/app/icon-192.png') }}" alt="" width="64" height="64" class="h-16 w-16 shrink-0">
            <div>
                <h1 class="text-2xl font-black">{{ $siteName }}</h1>
                <p class="mt-1 text-sm leading-6 text-brand-100">{{ __('site.app.subtitle') }}</p>
            </div>
        </div>
    </section>

    {{-- Install card: hidden inside the installed app (resources/js/app-install.js) --}}
    <section class="container-site pt-6" data-app-install hidden>
        <div class="card flex flex-col gap-3 border-brand-200 bg-brand-50 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">{{ __('site.app.install_title') }}</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">{{ __('site.app.install_body') }}</p>
                <p class="mt-2 hidden text-sm leading-6 text-slate-700" data-app-install-hint="ios">{{ __('site.app.install_ios') }}</p>
                <p class="mt-2 hidden text-sm leading-6 text-slate-700" data-app-install-hint="other">{{ __('site.app.install_other') }}</p>
            </div>
            <button type="button" data-app-install-button
                    class="btn-primary shrink-0 justify-center">
                {{ __('site.app.install_button') }}
            </button>
        </div>
    </section>

    <section class="container-site py-6">
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            @foreach ($tiles as [$label, $desc, $url, $icon])
                <a href="{{ $url }}" class="card group flex flex-col gap-3 p-4 transition hover:border-brand-300 sm:p-5">
                    <span class="flex h-12 w-12 items-center justify-center bg-brand-50 text-brand-700 transition group-hover:bg-brand-600 group-hover:text-white">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    </span>
                    <span>
                        <span class="block font-bold text-slate-900">{{ $label }}</span>
                        <span class="mt-1 block text-xs leading-5 text-slate-500">{{ $desc }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($projects->isNotEmpty())
        <section class="container-site pb-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">{{ __('site.app.recent_projects') }}</h2>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="text-sm font-medium text-brand-700">{{ __('site.common.view_all') }}</a>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($projects as $project)
                    @include('partials.project-card', ['project' => $project])
                @endforeach
            </div>
        </section>
    @endif

    {{-- The owner's way into the panel. Login only for now; the panel itself
         is the existing Filament admin. --}}
    <section class="container-site pb-10 text-center">
        <a href="{{ url('/admin/login') }}" class="inline-flex items-center gap-2 border border-slate-200 bg-white px-4 py-2 text-sm text-slate-500 transition hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            {{ __('site.app.admin_login') }}
        </a>
    </section>
@endsection
