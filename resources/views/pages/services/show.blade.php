@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    use App\Support\SiteSettings;
    $locale = app()->getLocale();
    $img = $service->image ? Storage::disk('public')->url($service->image) : null;
    $alt = $service->getTranslation('image_alt', $locale, false) ?: $service->getTranslation('title', $locale);
    $phone = SiteSettings::get('contact_phone');
    $whatsapp = SiteSettings::get('contact_whatsapp');
@endphp

@section('content')
    {{-- Header white, body on tint with white boxes, related services back on
         white. The body used to be white with the image and the description
         floating loose on it, exactly like the project page before. --}}
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site max-w-4xl py-10">
            <nav class="mb-4 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span>
                <a href="{{ route('services.index', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.services') }}</a>
                <span class="mx-1">/</span><span class="text-slate-600">{{ $service->getTranslation('title', $locale) }}</span>
            </nav>
            <div class="flex items-center gap-4">
                @if ($service->icon)
                    <span class="flex h-14 w-14 items-center justify-center bg-brand-600 text-white">@svg($service->icon, 'h-7 w-7')</span>
                @endif
                <h1 class="text-2xl font-black text-slate-900 sm:text-4xl">{{ $service->getTranslation('title', $locale) }}</h1>
            </div>
            @if ($short = $service->getTranslation('short_description', $locale, false))
                <p class="mt-4 max-w-2xl text-lg text-slate-500">{{ $short }}</p>
            @endif
        </div>
    </section>

    <div class="bg-slate-50">
    <div class="container-site max-w-4xl space-y-8 py-10 lg:py-14">
        {{-- Framed, so the image is an object on the page rather than a bleed. --}}
        @if ($img)
            <figure class="border border-slate-200 bg-white p-2">
                <img src="{{ $img }}" alt="{{ $alt }}" class="w-full">
            </figure>
        @endif

        @if ($body = $service->getTranslation('description', $locale, false))
            <div class="border border-slate-200 bg-white p-6 sm:p-8">
                <div class="prose prose-slate max-w-none prose-headings:font-display prose-headings:font-bold prose-a:text-brand-700">
                    {!! $body !!}
                </div>
            </div>
        @endif

        {{-- Was a pale brand-50 panel that barely separated from the page; a
             solid brand block makes the closing ask the loudest thing here. --}}
        <div class="bg-brand-700 p-8 text-center text-white">
            <h2 class="text-xl font-bold">{{ __('site.services.cta_title') }}</h2>
            <p class="mx-auto mt-2 max-w-xl text-brand-100">{{ __('site.services.cta_sub') }}</p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-pulse btn-pulse-light inline-flex bg-white px-6 py-3 text-sm font-bold text-brand-700 transition hover:bg-brand-50">{{ __('site.home.cta_quote') }}</a>
                @if ($whatsapp)
                    <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 bg-green-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-green-600">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        {{ __('site.contact.whatsapp') }}
                    </a>
                @endif
                @if ($phone)
                    <a href="tel:{{ \App\Support\Phone::firstTel($phone) }}" dir="ltr"
                       class="inline-flex items-center gap-2 border border-white/40 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        {{ $phone }}
                    </a>
                @endif
            </div>
        </div>
    </div>
    </div>

    @if ($others->isNotEmpty())
        <div class="border-t border-slate-200 bg-white py-14">
            <div class="container-site">
                <h2 class="section-title mb-8">{{ __('site.services.others') }}</h2>
                <div class="grid gap-6 sm:grid-cols-3">
                    @foreach ($others as $service)
                        <a href="{{ $service->getUrl($locale) }}" class="card p-6 transition">
                            <div class="mb-3 flex h-11 w-11 items-center justify-center bg-brand-50 text-brand-700">
                                @if ($service->icon)@svg($service->icon, 'h-5 w-5')@endif
                            </div>
                            <h3 class="font-bold text-slate-900">{{ $service->getTranslation('title', $locale) }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endsection
