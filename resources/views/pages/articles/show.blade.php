@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();
    $img = $article->featured_image ? Storage::disk('public')->url($article->featured_image) : null;
    $alt = $article->getTranslation('featured_image_alt', $locale, false) ?: $article->getTranslation('title', $locale);
@endphp

@section('content')
    {{-- Reading progress as a growing bamboo stalk (resources/js/reading-bamboo.js) --}}
    <div data-reading-bamboo="#article-body" class="reading-bamboo pointer-events-none fixed inset-x-0 top-0 z-50 h-1.5" aria-hidden="true">
        <div class="reading-bamboo-stalk relative h-full">
            <svg class="reading-bamboo-leaf absolute end-0 top-full h-3 w-6" viewBox="0 0 40 20"><path d="M2 2C14 0 30 4 38 14 26 18 10 14 2 2Z" fill="#65a30d"/><path d="M4 3L34 13" stroke="#3f6212" stroke-width="1.5"/></svg>
        </div>
    </div>

    <article>
        {{-- Header --}}
        <div class="border-b border-slate-200 bg-white">
            <div class="bg-slate-50">
        <div class="container-site max-w-4xl py-10 lg:py-14">
                <nav class="mb-4 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                    <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                    <span class="mx-1">/</span>
                    <a href="{{ route('articles.index', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.articles') }}</a>
                    @if ($article->category)
                        <span class="mx-1">/</span>
                        <a href="{{ $article->category->getUrl($locale) }}" class="hover:text-brand-700">{{ $article->category->getTranslation('name', $locale) }}</a>
                    @endif
                </nav>
                <h1 class="text-2xl font-black leading-snug text-slate-900 sm:text-4xl sm:leading-tight">
                    {{ $article->getTranslation('title', $locale) }}
                </h1>
                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-500">
                    @if ($article->author)
                        <span class="flex items-center gap-1.5">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            {{ $article->author->name }}
                        </span>
                    @endif
                    <span>{{ \App\Support\LocalizedDate::format($article->published_at) }}</span>
                    @if ($article->reading_time)<span>{{ __('site.articles.reading_time', ['min' => \App\Support\Digits::localize($article->reading_time)]) }}</span>@endif
                    <span>{{ number_format($article->views) }} {{ __('site.articles.views') }}</span>
                </div>
            </div>
        </div>

        <div class="bg-slate-50">
        <div class="container-site max-w-4xl py-10 lg:py-14">
            @if ($img)
                <figure class="mb-8 border border-slate-200 bg-white p-2">
                    <img src="{{ $img }}" alt="{{ $alt }}" class="w-full">
                </figure>
            @endif

            <div class="border border-slate-200 bg-white p-6 sm:p-8">
            <div id="article-body"
                 data-copy-sign data-title="{{ $article->getTranslation('title', $locale) }}" data-url="{{ url()->current() }}"
                 class="prose prose-slate max-w-none prose-headings:font-display prose-headings:font-bold prose-a:text-brand-700">
                {!! $article->getTranslation('body', $locale) !!}
            </div>
            </div>

            {{-- Tags --}}
            @if ($article->tags->isNotEmpty())
                <div class="mt-10 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-slate-600">{{ __('site.articles.tags') }}</span>
                    @foreach ($article->tags as $tag)
                        <a href="{{ $tag->getUrl($locale) }}" class=" bg-slate-100 px-3 py-1 text-xs text-slate-600 hover:bg-brand-50 hover:text-brand-700">
                            {{ $tag->getTranslation('name', $locale) }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
        </div>

        {{-- Related --}}
        @if ($related->isNotEmpty())
            <div class="border-t border-slate-200 bg-white py-14">
                <div class="container-site">
                    <h2 class="section-title mb-8">{{ __('site.articles.related') }}</h2>
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($related as $article)
                            @include('partials.article-card', ['article' => $article])
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </article>
@endsection
