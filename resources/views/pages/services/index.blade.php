@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();

    /*
     * Same trick as the project cards: with no uploaded image every service fell
     * back to one identical brand rectangle, so the grid read as a repeating
     * block. The shade is picked from the id, and it comes from the brand
     * variables so it follows the theme.
     */
    $shades = ['600', '700', '500', '800'];
@endphp

@section('content')
    {{--
        Header white, grid on tint, closing block full-bleed brand — the same
        three-surface rhythm as the projects pages. The grid used to sit on
        white, which left the white cards with no edge at all.
    --}}
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span><span class="text-slate-600">{{ __('site.nav.services') }}</span>
            </nav>
            <h1 class="text-3xl font-black text-slate-900">{{ __('site.services.index_title') }}</h1>
            <p class="mt-2 max-w-2xl text-slate-500">{{ __('site.services.index_sub') }}</p>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-slate-50 py-12 lg:py-16">
        <div class="container-site">
            @if ($services->isEmpty())
                <div class="border border-slate-200 bg-white p-12 text-center text-slate-400">{{ __('site.services.empty') }}</div>
            @elseif ($services->count() === 1)
                {{-- A single service → large, centered feature card with image --}}
                @php $service = $services->first(); @endphp
                <div class="mx-auto max-w-4xl">
                    <a href="{{ $service->getUrl($locale) }}" class="card group grid overflow-hidden transition md:grid-cols-2">
                        <div class="relative min-h-[260px]" style="background-color: rgb(var(--brand-{{ $shades[$service->id % count($shades)] }}))">
                            @if ($service->image)
                                <img src="{{ Storage::disk('public')->url($service->image) }}"
                                     alt="{{ $service->getTranslation('image_alt', $locale, false) ?: $service->getTranslation('title', $locale) }}"
                                     class="absolute inset-0 h-full w-full object-cover">
                            @else
                                <div class="absolute inset-0 opacity-25"
                                     style="background-image:linear-gradient(to right, #fff 1px, transparent 1px),linear-gradient(to bottom, #fff 1px, transparent 1px);background-size:32px 32px"></div>
                                <div class="relative flex h-full items-center justify-center text-white/90">
                                    @if ($service->icon)
                                        @svg($service->icon, 'h-20 w-20')
                                    @else
                                        <svg class="h-20 w-20" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.9 23.9 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="p-8 lg:p-10">
                            <div class="mb-5 inline-flex h-12 w-12 items-center justify-center bg-brand-50 text-brand-700">
                                @if ($service->icon)
                                    @svg($service->icon, 'h-6 w-6')
                                @else
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.9 23.9 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                @endif
                            </div>
                            <h2 class="text-2xl font-black leading-tight text-slate-900 transition group-hover:text-brand-700 lg:text-3xl">{{ $service->getTranslation('title', $locale) }}</h2>
                            <p class="mt-4 leading-8 text-slate-600">{{ $service->getTranslation('short_description', $locale, false) }}</p>
                            <span class="btn-primary mt-7 inline-flex">{{ __('site.services.view_and_quote') }}</span>
                        </div>
                    </a>
                </div>
            @else
                {{-- Multiple services → responsive grid, each with its image --}}
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 {{ $services->count() === 2 ? 'lg:mx-auto lg:max-w-4xl' : '' }}">
                    @foreach ($services as $service)
                        <a href="{{ $service->getUrl($locale) }}" class="card group flex flex-col overflow-hidden transition hover:-translate-y-1">
                            <div class="relative aspect-[4/3]" style="background-color: rgb(var(--brand-{{ $shades[$service->id % count($shades)] }}))">
                                @if ($service->image)
                                    <img src="{{ Storage::disk('public')->url($service->image) }}"
                                         alt="{{ $service->getTranslation('image_alt', $locale, false) ?: $service->getTranslation('title', $locale) }}"
                                         class="absolute inset-0 h-full w-full object-cover">
                                @else
                                    <div class="absolute inset-0 opacity-25"
                                         style="background-image:linear-gradient(to right, #fff 1px, transparent 1px),linear-gradient(to bottom, #fff 1px, transparent 1px);background-size:28px 28px"></div>
                                    <div class="relative flex h-full items-center justify-center text-white/90">
                                        @if ($service->icon)
                                            @svg($service->icon, 'h-12 w-12')
                                        @else
                                            <svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.9 23.9 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-7">
                                <h2 class="mb-2 text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $service->getTranslation('title', $locale) }}</h2>
                                <p class="flex-1 text-sm leading-7 text-slate-500">{{ $service->getTranslation('short_description', $locale, false) }}</p>

                                {{-- Every card ends on the same affordance, so the
                                     grid does not read as a wall of paragraphs. --}}
                                <span class="mt-5 inline-flex items-center gap-1 text-sm font-bold text-brand-700">
                                    {{ __('site.services.view_and_quote') }}
                                    <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- The page used to stop dead after the grid. --}}
    <section class="bg-brand-700">
        <div class="container-site px-8 py-14 text-center text-white sm:px-16">
            <h2 class="text-2xl font-extrabold sm:text-3xl">{{ __('site.services.cta_title') }}</h2>
            <p class="mx-auto mt-3 max-w-2xl text-brand-100">{{ __('site.services.cta_sub') }}</p>
            <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-pulse btn-pulse-light mt-7 inline-flex bg-white px-6 py-3 text-sm font-bold text-brand-700 transition hover:bg-brand-50">
                {{ __('site.home.cta_quote') }}
            </a>
        </div>
    </section>
@endsection
