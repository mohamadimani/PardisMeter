@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $dir = $direction ?? \App\Support\Locales::direction($locale);
@endphp

@section('content')
    {{--
        Header white, grid on tint, closing block full-bleed brand. The grid used
        to sit on white, which made every white card invisible as a card — the
        page read as one field of text. The tint is what gives the cards an edge.
    --}}
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span><span class="text-slate-600">{{ __('site.nav.projects') }}</span>
            </nav>

            <h1 class="text-3xl font-black text-slate-900">{{ __('site.projects.index_title') }}</h1>
            <p class="mt-2 max-w-2xl text-slate-500">{{ __('site.projects.index_sub') }}</p>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-slate-50 py-12 lg:py-16">
        <div class="container-site">
            {{-- Category filter --}}
            @if (count($categories) > 1)
                {{--
                    On the tinted background the old grey chips nearly disappeared,
                    so the inactive ones are white with a hairline border — they
                    read as buttons, and the solid brand one is unmistakably the
                    current filter.
                --}}
                <div class="mb-8 flex flex-wrap items-center gap-2">
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}"
                       class="border px-4 py-2 text-sm font-bold transition {{ ! $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-400 hover:text-brand-700' }}">
                        {{ __('site.projects.all') }}
                    </a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('projects.index', ['locale' => $locale, 'cat' => $cat]) }}"
                           class="border px-4 py-2 text-sm font-bold transition {{ $active === $cat ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-400 hover:text-brand-700' }}">
                            {{ __("site.projects.categories.{$cat}") }}
                        </a>
                    @endforeach

                    {{-- How many are being shown, so the filter has visible effect. --}}
                    @if ($projects->isNotEmpty())
                        <span class="ms-auto text-sm text-slate-400">
                            {{ trans_choice('site.projects.count', $projects->count(), ['count' => $projects->count()]) }}
                        </span>
                    @endif
                </div>
            @endif

            @if ($projects->isEmpty())
                <div class="border border-slate-200 bg-white p-12 text-center text-slate-400">{{ __('site.projects.empty') }}</div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $project)
                        @include('partials.project-card', ['project' => $project])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- CTA — full bleed, like the one that closes the home page. --}}
    <section class="bg-brand-700">
        <div class="container-site px-8 py-14 text-center text-white sm:px-16">
            <h2 class="text-2xl font-extrabold sm:text-3xl">{{ __('site.projects.cta_title') }}</h2>
            <p class="mx-auto mt-3 max-w-2xl text-brand-100">{{ __('site.projects.cta_sub') }}</p>
            <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-pulse btn-pulse-light mt-7 inline-flex bg-white px-6 py-3 text-sm font-bold text-brand-700 transition hover:bg-brand-50">
                {{ __('site.home.cta_quote') }}
            </a>
        </div>
    </section>
@endsection
