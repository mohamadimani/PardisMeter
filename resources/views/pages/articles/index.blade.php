@extends('layouts.app')

@php $locale = app()->getLocale(); @endphp

@section('content')
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span>
                <span class="text-slate-600">{{ __('site.nav.articles') }}</span>
            </nav>
            <h1 class="text-3xl font-black text-slate-900">{{ __('site.articles.index_title') }}</h1>
            <p class="mt-2 text-slate-500">{{ __('site.articles.index_sub') }}</p>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-slate-50 py-12 lg:py-16">
        {{--
            The categories sidebar was removed while there is only one category:
            a box listing "Articles (10)" said nothing and cost a third of the
            width. Three columns of nine per page fill three full rows.
        --}}
        <div class="container-site">
            @if ($articles->isEmpty())
                <div class="border border-slate-200 bg-white p-12 text-center text-slate-400">{{ __('site.articles.empty') }}</div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        @include('partials.article-card', ['article' => $article])
                    @endforeach
                </div>
                <div class="mt-10">{{ $articles->links('partials.pagination') }}</div>
            @endif
        </div>
    </section>
@endsection
