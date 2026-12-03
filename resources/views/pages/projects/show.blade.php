@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();
    $dir = $direction ?? \App\Support\Locales::direction($locale);
    $img = $project->image ? Storage::disk('public')->url($project->image) : null;
    $alt = $project->getTranslation('image_alt', $locale, false) ?: $project->getTranslation('title', $locale);
    $tech = $project->techList();
    $gallery = $project->gallery ?? [];
    $client = $project->getTranslation('client', $locale, false);
    $role = $project->getTranslation('role', $locale, false);
@endphp

@section('content')
    {{--
        Header on white, body on tint, related projects back on white. Before
        this everything was white on white — the featured image, the description
        and the gallery all floated in one column with nothing around them, and
        the sidebar was the only thing on the page that looked like a box. The
        alternation is what lets the white cards below read as cards at all.
    --}}
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-10">
            <nav class="mb-4 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.projects') }}</a>
                <span class="mx-1">/</span><span class="text-slate-600">{{ $project->getTranslation('title', $locale) }}</span>
            </nav>

            {{-- The category badge used to sit here, above the title. It moved
                 into the sidebar as a labelled row: the same fact reads better
                 next to client and role than as a floating chip. --}}
            <h1 class="text-2xl font-black text-slate-900 sm:text-4xl">{{ $project->getTranslation('title', $locale) }}</h1>

            @if ($short = $project->getTranslation('short_description', $locale, false))
                <p class="mt-4 max-w-2xl text-lg text-slate-500">{{ $short }}</p>
            @endif

            @php
                // Shown on the button so the eye has something concrete to catch.
                $projectHost = $project->project_url
                    ? preg_replace('/^www\./', '', (string) parse_url($project->project_url, PHP_URL_HOST))
                    : null;
            @endphp

            @if ($project->project_url || $project->repo_url)
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @if ($project->project_url)
                        {{--
                            Bigger than a normal button, and it carries the domain.
                            Styled the same as every other primary button, this one
                            was being skipped: the whole site trains the eye to read
                            a solid green button as "order a project", so this one
                            got filtered out before it was read. A real domain name
                            is concrete and breaks that pattern.
                        --}}
                        <a href="{{ $project->project_url }}" target="_blank" rel="noopener nofollow"
                           class="btn-primary gap-2.5 px-6 py-3.5 text-base">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>{{ __('site.projects.visit_site') }}</span>
                            @if ($projectHost)
                                <span dir="ltr" class="border-s border-white/30 ps-2.5 text-sm font-normal text-white/85">{{ $projectHost }}</span>
                            @endif
                        </a>
                    @endif
                    @if ($project->repo_url)
                        <a href="{{ $project->repo_url }}" target="_blank" rel="noopener nofollow" class="btn-outline inline-flex items-center gap-2">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                            {{ __('site.projects.view_code') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <div class="bg-slate-50">
        <div class="container-site grid items-start gap-8 py-10 lg:grid-cols-3 lg:py-14">
        {{-- Main --}}
        <div class="space-y-8 lg:col-span-2">
            {{-- Framed, not bleeding into the page: the border turns the image
                 into an object instead of a backdrop. --}}
            @if ($img)
                <figure class="border border-slate-200 bg-white p-2">
                    <img src="{{ $img }}" alt="{{ $alt }}" class="w-full">
                </figure>
            @endif

            @if ($body = $project->getTranslation('description', $locale, false))
                <div class="border border-slate-200 bg-white p-6 sm:p-8">
                    <h2 class="section-title mb-5">{{ __('site.projects.about_heading') }}</h2>
                    <div class="prose prose-slate max-w-none prose-headings:font-display prose-headings:font-bold prose-a:text-brand-700">
                        {!! $body !!}
                    </div>
                </div>
            @endif

            @if ($gallery)
                <div class="border border-slate-200 bg-white p-6 sm:p-8">
                    <h2 class="section-title mb-5">{{ __('site.projects.gallery') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($gallery as $shot)
                            <a href="{{ Storage::disk('public')->url($shot) }}" target="_blank" rel="noopener"
                               class="overflow-hidden border border-slate-200 transition hover:border-brand-400">
                                <img src="{{ Storage::disk('public')->url($shot) }}" alt="{{ $alt }}" loading="lazy"
                                     class="h-full w-full object-cover transition duration-500 hover:scale-105">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <aside class="lg:col-span-1">
            <div class="card sticky top-24 p-6">
                <dl class="space-y-4 text-sm">
                    @if ($label = $project->categoryLabel())
                        <div>
                            <dt class="font-bold text-slate-400">{{ __('site.projects.type') }}</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $label }}</dd>
                        </div>
                    @endif
                    @if ($client)
                        <div>
                            <dt class="font-bold text-slate-400">{{ __('site.projects.client') }}</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $client }}</dd>
                        </div>
                    @endif
                    @if ($role)
                        <div>
                            <dt class="font-bold text-slate-400">{{ __('site.projects.role') }}</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ $role }}</dd>
                        </div>
                    @endif
                    @if ($project->completed_at)
                        <div>
                            <dt class="font-bold text-slate-400">{{ __('site.projects.completed_at') }}</dt>
                            <dd class="mt-1 font-semibold text-slate-800">{{ \App\Support\LocalizedDate::format($project->completed_at, $locale) }}</dd>
                        </div>
                    @endif
                    @if ($tech)
                        <div>
                            <dt class="font-bold text-slate-400">{{ __('site.projects.tech') }}</dt>
                            <dd class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($tech as $item)
                                    <span class="bg-brand-50 px-2 py-1 text-xs font-semibold text-brand-700">{{ $item }}</span>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>

                {{--
                    Two actions side by side once there is a live site to visit:
                    the sidebar is what stays in view while the description is
                    read, so the link has to be reachable from here too — not
                    only from the top of the page.

                    "View site" is the outline one: the solid green keeps meaning
                    "order" so the two are told apart at a glance. With no live
                    URL the order button simply spans the full width as before.
                --}}
                <div class="mt-6 grid gap-2 {{ $project->project_url ? 'grid-cols-2' : 'grid-cols-1' }}">
                    @if ($project->project_url)
                        <a href="{{ $project->project_url }}" target="_blank" rel="noopener nofollow"
                           class="btn-outline justify-center gap-1.5 px-3">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            {{ __('site.projects.visit_site') }}
                        </a>
                    @endif

                    <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-primary btn-pulse justify-center px-3">{{ __('site.home.cta_quote') }}</a>
                </div>
            </div>
        </aside>
        </div>
    </div>

    @if ($others->isNotEmpty())
        <div class="border-t border-slate-200 bg-white py-14">
            <div class="container-site">
                <h2 class="section-title mb-8">{{ __('site.projects.others') }}</h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $project)
                        @include('partials.project-card', ['project' => $project])
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endsection
