@extends('layouts.app')

@php $locale = app()->getLocale(); @endphp

@section('content')
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span>
                <a href="{{ route('articles.index', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.articles') }}</a>
                <span class="mx-1">/</span>
                <span class="text-slate-600">{{ $category->getTranslation('name', $locale) }}</span>
            </nav>
            <h1 class="text-3xl font-black text-slate-900">{{ $category->getTranslation('name', $locale) }}</h1>
            @if ($desc = $category->getTranslation('description', $locale, false))
                <p class="mt-2 max-w-2xl text-slate-500">{{ $desc }}</p>
            @endif
        </div>
    </section>

    <section class="container-site py-12">
        @if ($articles->isEmpty())
            <div class="card p-12 text-center text-slate-400">{{ __('site.articles.category_empty') }}</div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    @include('partials.article-card', ['article' => $article])
                @endforeach
            </div>
            <div class="mt-10">{{ $articles->links('partials.pagination') }}</div>
        @endif
    </section>
@endsection
