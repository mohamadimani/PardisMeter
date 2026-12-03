@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();
    $img = $page->featured_image ? Storage::disk('public')->url($page->featured_image) : null;
    $alt = $page->getTranslation('featured_image_alt', $locale, false) ?: $page->getTranslation('title', $locale);
@endphp

@section('content')
    <section class="border-b border-slate-100 bg-slate-50">
        <div class="container-site max-w-4xl py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span>
                <span class="text-slate-600">{{ $page->getTranslation('title', $locale) }}</span>
            </nav>
            <h1 class="text-3xl font-black text-slate-900 sm:text-4xl">{{ $page->getTranslation('title', $locale) }}</h1>
            @if ($excerpt = $page->getTranslation('excerpt', $locale, false))
                <p class="mt-3 max-w-2xl text-lg text-slate-500">{{ $excerpt }}</p>
            @endif
        </div>
    </section>

    <div class="container-site max-w-4xl py-10">
        @if ($img)
            <img src="{{ $img }}" alt="{{ $alt }}" class="mb-8 w-full">
        @endif
        <div class="prose prose-slate max-w-none prose-headings:font-bold prose-a:text-brand-700">
            {!! $page->getTranslation('body', $locale) !!}
        </div>
    </div>

    {{--
        Team — only on the About page, and only when someone is active. Wider
        than the article column above: three cards do not fit in max-w-4xl.
    --}}
    @if ($team->isNotEmpty())
        <section id="team" class="border-t border-slate-100 bg-slate-50 py-16 lg:py-20">
            <div class="container-site">
                @include('partials.section-head', [
                    'title' => __('site.team.heading'),
                    'sub' => __('site.team.sub'),
                ])

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($team as $member)
                        @php
                            $memberName = $member->localized('name');
                            $memberRole = $member->localized('role');
                            $memberBio = $member->localized('bio');
                            $memberSkills = $member->skillList();
                            $memberLinks = $member->linkList();
                        @endphp

                        {{-- min-w-0: same reason as the testimonial cards — a long
                             unbroken string must not stretch the grid column. --}}
                        <article class="card flex h-full min-w-0 flex-col">
                            @if ($photo = $member->photoUrl())
                                <img src="{{ $photo }}" alt="{{ $memberName }}" loading="lazy"
                                     class="aspect-[4/5] w-full bg-slate-100 object-cover">
                            @else
                                <div class="flex aspect-[4/5] w-full items-center justify-center bg-brand-600 text-6xl font-black text-white" aria-hidden="true">
                                    {{ $member->initial() }}
                                </div>
                            @endif

                            <div class="flex flex-1 flex-col p-6">
                                <h3 class="break-words text-lg font-extrabold text-slate-900">{{ $memberName }}</h3>

                                @if ($memberRole)
                                    <p class="mt-1 break-words text-sm font-semibold text-brand-700">{{ $memberRole }}</p>
                                @endif

                                @if ($member->experience_years)
                                    <p class="mt-1 text-xs text-slate-500">{{ __('site.team.experience', ['count' => $member->experience_years]) }}</p>
                                @endif

                                @if ($memberBio)
                                    <p class="mt-4 break-words leading-7 text-slate-600">{{ $memberBio }}</p>
                                @endif

                                @if ($memberSkills)
                                    <div class="mt-5">
                                        <h4 class="sr-only">{{ __('site.team.skills') }}</h4>
                                        <ul class="flex flex-wrap gap-2">
                                            @foreach ($memberSkills as $skill)
                                                <li class="border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $skill }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if ($memberLinks)
                                    {{-- mt-auto keeps the icon rows aligned across cards of different length. --}}
                                    <div class="mt-auto flex flex-wrap gap-2 pt-6">
                                        @foreach ($memberLinks as $memberLink)
                                            <a href="{{ $memberLink['url'] }}"
                                               @unless (in_array($memberLink['platform'], ['email', 'phone'])) target="_blank" rel="noopener noreferrer" @endunless
                                               title="{{ $memberLink['label'] }}"
                                               aria-label="{{ $memberName }} — {{ $memberLink['label'] }}"
                                               class="flex h-9 w-9 items-center justify-center border border-slate-200 text-slate-500 transition hover:border-brand-400 hover:text-brand-700">
                                                @include('partials.social-icon', ['platform' => $memberLink['platform']])
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
