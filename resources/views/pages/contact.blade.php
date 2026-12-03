@extends('layouts.app')

@php
    use App\Support\SiteSettings;
    $locale = app()->getLocale();
    // One box per office: address and phone together (App\Support\Offices).
    $offices = \App\Support\Offices::all();
    $hours = SiteSettings::get('working_hours');
    $whatsapp = SiteSettings::get('contact_whatsapp');
    $map = SiteSettings::get('contact_map_embed');
@endphp

@push('livewire', 1)

@section('content')
    {{-- Header white, body on tint, map back on white. The cards on this page
         are white, so on a white body none of them had an edge and the whole
         thing read as one column of text. --}}
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span><span class="text-slate-600">{{ __('site.nav.contact') }}</span>
            </nav>
            <h1 class="text-3xl font-black text-slate-900">{{ __('site.contact.title') }}</h1>
            <p class="mt-2 max-w-2xl text-slate-500">{{ __('site.contact.subtitle') }}</p>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-slate-50 py-12 lg:py-16">
        <div class="container-site grid gap-8 lg:grid-cols-5">
        {{-- Info --}}
        <div class="space-y-4 lg:col-span-2">
            {{-- Each office in its own box: where it is, and the number to call
                 there. A new representative added in Settings gets a box of its own. --}}
            @foreach ($offices as $office)
                <div class="card divide-y divide-slate-100">
                    @if ($office['address'])
                        <div class="flex items-start gap-4 p-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-brand-50 text-brand-700">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
                            </span>
                            <span><span class="block text-xs text-slate-400">{{ $office['label'] }}</span><span class="font-semibold leading-7 text-slate-800">{{ $office['address'] }}</span></span>
                        </div>
                    @endif
                    @if ($office['phones'])
                        <div class="flex items-start gap-4 p-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-brand-50 text-brand-700">@include('partials.social-icon', ['platform' => 'phone'])</span>
                            <span>
                                <span class="block text-xs text-slate-400">{{ $office['address'] ? __('site.contact.phone') : $office['label'] }}</span>
                                @foreach ($office['phones'] as $number)
                                    <a href="tel:{{ \App\Support\Phone::tel($number) }}" dir="ltr" class="block text-end font-semibold {{ $office['head'] ? 'text-slate-800' : 'text-brand-700' }} hover:underline">{{ $number }}</a>
                                @endforeach
                            </span>
                        </div>
                    @endif
                </div>
            @endforeach
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="card flex items-center gap-4 p-5 transition">
                    <span class="flex h-11 w-11 items-center justify-center bg-green-50 text-green-600">@include('partials.social-icon', ['platform' => 'whatsapp'])</span>
                    <span><span class="block text-xs text-slate-400">{{ __('site.contact.whatsapp') }}</span><span dir="ltr" class="font-semibold text-slate-800">{{ $whatsapp }}</span></span>
                </a>
            @endif
            @if ($hours)
                <div class="card flex items-center gap-4 p-5">
                    <span class="flex h-11 w-11 items-center justify-center bg-brand-50 text-brand-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                    </span>
                    <span><span class="block text-xs text-slate-400">{{ __('site.contact.hours') }}</span><span class="font-semibold text-slate-800">{{ $hours }}</span></span>
                </div>
            @endif

            {{-- Social accounts. Same list as the footer, shared by the view
                 composer in AppServiceProvider. --}}
            @if (! empty($socialLinks) && $socialLinks->isNotEmpty())
                <div class="card p-5">
                    <span class="block text-xs text-slate-400">{{ __('site.contact.social') }}</span>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer"
                               title="{{ $social->displayLabel() }}"
                               class="flex h-11 w-11 items-center justify-center border border-slate-200 bg-white text-slate-600 transition hover:border-brand-600 hover:bg-brand-50 hover:text-brand-700">
                                @include('partials.social-icon', ['platform' => $social->platform, 'socialLink' => $social])
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Form --}}
        <div class="lg:col-span-3">
            <div class="card p-6 sm:p-8">
                <h2 class="mb-6 text-xl font-bold text-slate-900">{{ __('site.contact.send') }}</h2>
                @livewire('contact-form')
            </div>
        </div>
        </div>
    </section>

    @if ($map)
        <section class="bg-white py-12 lg:py-16">
            <div class="container-site">
                <h2 class="section-title mb-6">{{ __('site.contact.map_heading') }}</h2>
                <div class="overflow-hidden border border-slate-200 [&_iframe]:h-[400px] [&_iframe]:w-full [&_iframe]:border-0">
                    {!! $map !!}
                </div>
            </div>
        </section>
    @endif
@endsection
