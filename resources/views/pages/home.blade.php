@extends('layouts.app')

@php
    use App\Support\SiteSettings;
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();
    $dir = $direction ?? \App\Support\Locales::direction($locale);
    $siteName = SiteSettings::get('site_name', config('app.name'));
    $tagline = SiteSettings::get('site_tagline');

    // Read for this locale only. SiteSettings::get() would fall back to another
    // language's text, and a Persian subtitle under an English page is worse
    // than the English default from the translation file.
    $introMap = SiteSettings::all()['site_intro'] ?? null;
    $intro = is_array($introMap) ? ($introMap[$locale] ?? null) : $introMap;

    // Closing call to action: the first of possibly several numbers (App\Support\Phone).
    $ctaPhone = SiteSettings::get('contact_phone');
    $ctaTel = $ctaPhone ? \App\Support\Phone::firstTel($ctaPhone) : null;
    $ctaWhatsapp = SiteSettings::get('contact_whatsapp');
@endphp

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-white">
        {{-- A drafting grid instead of a colour wash: texture, but no gradient. --}}
        <div class="absolute inset-0 -z-10 opacity-70"
             style="background-image:linear-gradient(to right, rgb(var(--brand-100)) 1px, transparent 1px),linear-gradient(to bottom, rgb(var(--brand-100)) 1px, transparent 1px);background-size:64px 64px"></div>

        {{-- 7/5, not 6/6. The off-balance split is what breaks the template silhouette. --}}
        <div class="container-site grid items-center gap-12 py-16 lg:grid-cols-12 lg:py-24">
            <div class="lg:col-span-7">
                {{-- The greeting badge was a personal one ("Hi, I'm …") with no
                     team equivalent, so it is gone along with its lang key. --}}
                <h1 class="text-3xl font-black leading-tight text-slate-900 sm:text-4xl lg:text-5xl lg:leading-tight">
                    {{ $tagline ?: __('site.home.tagline_default') }}
                </h1>
                <p class="mt-5 max-w-xl text-lg font-medium leading-8 text-slate-700">
                    {{ filled($intro) ? $intro : __('site.home.intro') }}
                </p>
                {{--
                    One button and one quiet link. Three equal-weight buttons
                    (order, pricing, portfolio) gave the visitor a choice to make
                    before anything else, and on a phone they pushed the image
                    below the fold. Pricing is still one tap away in the header
                    and the mobile menu.
                --}}
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-4">
                    <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-primary btn-pulse">{{ __('site.home.cta_quote') }}</a>
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex items-center gap-1 text-sm font-bold text-brand-700 hover:text-brand-800 hover:underline">
                        {{ __('site.home.see_projects') }}
                        <svg class="h-4 w-4 {{ $dir === 'rtl' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
            <div class="relative lg:col-span-5">
                @if ($gallery->isNotEmpty())
                    <div class="relative aspect-square overflow-hidden"
                         x-data="{ active: 0, count: {{ $gallery->count() }}, timer: null }"
                         x-init="if (count > 1) timer = setInterval(() => { active = (active + 1) % count }, 5000)"
                         @mouseenter="clearInterval(timer)"
                         @mouseleave="if (count > 1) timer = setInterval(() => { active = (active + 1) % count }, 5000)">
                        @foreach ($gallery as $slide)
                            <img src="{{ $slide->getUrl() }}" alt="{{ $slide->altText($locale) }}"
                                 loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                 :class="active === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'"
                                 class="absolute inset-0 h-full w-full object-cover transition-opacity duration-700 ease-in-out">
                        @endforeach

                        @if ($gallery->count() > 1)
                            <button type="button" @click="active = (active - 1 + count) % count" aria-label="{{ __('site.common.prev_slide') }}"
                                    class="absolute {{ $dir === 'rtl' ? 'right-3' : 'left-3' }} top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/80 text-slate-800 transition hover:bg-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button type="button" @click="active = (active + 1) % count" aria-label="{{ __('site.common.next_slide') }}"
                                    class="absolute {{ $dir === 'rtl' ? 'left-3' : 'right-3' }} top-1/2 z-10 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/80 text-slate-800 transition hover:bg-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </button>
                            <div class="absolute bottom-4 left-1/2 z-10 flex -translate-x-1/2 gap-2">
                                @foreach ($gallery as $slide)
                                    <button type="button" @click="active = {{ $loop->index }}" aria-label="{{ __('site.common.go_to_slide') }} {{ $loop->iteration }}"
                                            :class="active === {{ $loop->index }} ? 'w-6 bg-white' : 'w-2 bg-white/60'"
                                            class="h-2 rounded-full transition-all"></button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div class="aspect-square bg-brand-600"></div>
                @endif
                <div class="absolute -bottom-6 {{ $dir === 'rtl' ? '-left-6' : '-right-6' }} z-20 bg-white p-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center bg-brand-50 text-brand-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            {{-- A count from the portfolio rather than "clean code,
                                 full support", which every agency claims. Falls
                                 back to that wording while the portfolio is thin. --}}
                            @if ($projectCount >= 3)
                                <p class="text-sm font-bold text-slate-900">{{ __('site.home.badge_projects', ['count' => \App\Support\Digits::localize($projectCount)]) }}</p>
                                <p class="text-xs text-slate-500">{{ __('site.home.badge_range') }}</p>
                            @else
                                <p class="text-sm font-bold text-slate-900">{{ __('site.home.badge_quality') }}</p>
                                <p class="text-xs text-slate-500">{{ __('site.home.badge_support') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{--
        Surfaces alternate white → tint → white → tint from here to the footer,
        and every section carries a top rule. Before this, two pairs of adjacent
        sections shared a background, so six sections read as three blocks with
        nothing between them.
    --}}

    {{-- Portfolio --}}
    @if ($projects->isNotEmpty())
        <section class="border-t border-slate-200 bg-slate-50 py-20 lg:py-24">
            <div class="container-site">
                @include('partials.section-head', [
                    'title' => __('site.projects.home_heading'),
                    'sub' => __('site.projects.home_sub'),
                ])
                <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $project)
                        @include('partials.project-card', ['project' => $project])
                    @endforeach
                </div>
                <div class="mt-10 text-center">
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="btn-outline">{{ __('site.projects.view_all') }}</a>
                </div>
            </div>
        </section>
    @endif

    {{-- How to order --}}
    <section class="border-t border-slate-200 bg-white py-20 lg:py-24">
        <div class="container-site">
            @include('partials.section-head', [
                'title' => __('site.order.heading'),
                'sub' => __('site.order.sub'),
            ])
            <div class="mt-12 grid gap-5 sm:grid-cols-3">
                @foreach ([
                    ['1', __('site.order.step1_title'), __('site.order.step1_desc'), 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                    ['2', __('site.order.step2_title'), __('site.order.step2_desc'), 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                    ['3', __('site.order.step3_title'), __('site.order.step3_desc'), 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'],
                ] as [$num, $stepTitle, $stepDesc, $stepIcon])
                    <div class="card relative bg-white p-6">
                        <span class="absolute {{ $dir === 'rtl' ? 'left-5' : 'right-5' }} top-4 text-4xl font-black text-brand-100">{{ \App\Support\Digits::localize($num) }}</span>
                        <div class="mb-3 flex h-11 w-11 items-center justify-center bg-brand-50 text-brand-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $stepIcon }}"/></svg>
                        </div>
                        <h3 class="mb-1 font-bold text-slate-900">{{ $stepTitle }}</h3>
                        <p class="text-sm leading-7 text-slate-500">{{ $stepDesc }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-10 text-center">
                <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-primary btn-pulse">{{ __('site.home.cta_quote') }}</a>
            </div>
        </div>
    </section>

    {{-- مطب یار, our own product for doctors (/fa/matabyar). Persian only,
         like the page it leads to. --}}
    @if ($locale === 'fa' && Route::has('matabyar'))
        <section class="bg-slate-900 text-white">
            <div class="container-site flex flex-col items-start gap-5 py-8 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/matabyar/booking.webp') }}" alt="" width="1400" height="875" loading="lazy"
                         class="hidden h-16 w-28 object-cover ring-1 ring-white/10 sm:block">
                    <div>
                        <span class="text-xs font-bold text-brand-300">محصول بامبو وب برای پزشکان</span>
                        <p class="mt-1 text-lg font-extrabold">مطب یار؛ سایت اختصاصی پزشک با نوبت‌دهی و پرداخت آنلاین</p>
                    </div>
                </div>
                <a href="{{ route('matabyar', ['locale' => 'fa']) }}" class="btn-primary shrink-0">آشنایی با مطب یار</a>
            </div>
        </section>
    @endif

    {{--
        Testimonials come right after the work and how it is done, before the
        list of services: proof first, while the visitor is still deciding.
        They used to close the page, after the call to action, where few
        visitors ever got to them.

        The whole section disappears when there is nothing active, rather than
        showing an empty shell — an empty testimonials block is worse than none.
    --}}
    @if ($testimonials->isNotEmpty())
        <section class="border-t border-slate-200 bg-slate-50 py-20 lg:py-24">
            <div class="container-site">
                @include('partials.section-head', [
                    'title' => __('site.home.testimonials_heading'),
                    'sub' => __('site.home.testimonials_sub'),
                ])

                <div class="snap-rail mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($testimonials as $testimonial)
                        {{--
                            min-w-0 is load-bearing. A grid item defaults to
                            min-width:auto, so it refuses to shrink below its
                            content's min-content width — and one testimonial
                            containing a long unbroken string (a URL, or pasted
                            text with no spaces) stretched the whole column past
                            the viewport and gave the page a sideways scrollbar.
                            The card is now allowed to be narrower than its text,
                            and the text below is told to wrap mid-word.
                        --}}
                        <figure class="card flex h-full min-w-0 flex-col p-7">
                            {{-- Stars first: the score is read before the words. --}}
                            <div class="flex gap-0.5 text-brand-600" aria-label="{{ $testimonial->stars() }} / 5">
                                @for ($i = 1; $i <= 5; $i++)
                                    <svg class="h-4 w-4 {{ $i <= $testimonial->stars() ? 'fill-current' : 'fill-slate-200' }}" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M10 1.5l2.47 5.01 5.53.8-4 3.9.94 5.51L10 14.13l-4.94 2.6.94-5.52-4-3.9 5.53-.8L10 1.5z"/>
                                    </svg>
                                @endfor
                            </div>

                            <blockquote class="mt-4 flex-1 break-words leading-8 text-slate-600">{{ $testimonial->getTranslation('quote', $locale) }}</blockquote>

                            <figcaption class="mt-6 flex items-center gap-3 border-t border-slate-100 pt-5">
                                {{-- Initial instead of a photo: a stock avatar would
                                     undercut the very thing this block is for. --}}
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-brand-600 text-lg font-black text-white">{{ $testimonial->initial() }}</span>
                                <span class="min-w-0">
                                    <span class="block truncate font-bold text-slate-900">{{ $testimonial->name }}</span>
                                    @if ($role = $testimonial->getTranslation('role', $locale, false))
                                        <span class="block truncate text-xs text-slate-500">{{ $role }}</span>
                                    @elseif ($testimonial->project)
                                        <span class="block truncate text-xs text-slate-500">{{ $testimonial->project->getTranslation('title', $locale) }}</span>
                                    @endif
                                </span>
                                {{-- The work the quote is about, one tap away: a
                                     named customer plus the site itself is proof
                                     a stock avatar never was. --}}
                                @if ($testimonial->project?->is_active)
                                    <a href="{{ $testimonial->project->getUrl($locale) }}" class="ms-auto shrink-0 text-xs font-bold text-brand-700 hover:underline">{{ __('site.projects.view_project') }}</a>
                                @endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Services — below the proof, not straight under the hero. The site leads
         with custom online shops (see the portfolio); the other services (CRM,
         company and personal sites) are here for whoever came looking for them. --}}
    <section class="border-t border-slate-200 bg-white py-20 lg:py-24">
        <div class="container-site">
        @include('partials.section-head', [
            'title' => $services->isNotEmpty() ? __('site.home.services_heading') : __('site.home.why_us', ['name' => $siteName]),
            'sub' => __('site.home.services_sub'),
        ])
        @if ($services->isEmpty())
            {{-- No services yet → generic value propositions --}}
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    [__('site.home.feature1_title'), __('site.home.feature1_desc'), 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                    [__('site.home.feature2_title'), __('site.home.feature2_desc'), 'M18 10a8 8 0 11-16 0 8 8 0 0116 0zM12 6v6l4 2'],
                    [__('site.home.feature3_title'), __('site.home.feature3_desc'), 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.771c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.518-4.674z'],
                ] as [$title, $text, $icon])
                    <div class="card p-7 transition hover:-translate-y-1">
                        <div class="mb-4 flex h-12 w-12 items-center justify-center bg-brand-50 text-brand-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        </div>
                        <h3 class="mb-2 text-lg font-bold text-slate-900">{{ $title }}</h3>
                        <p class="text-sm leading-7 text-slate-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        @elseif ($services->count() === 1)
            {{-- A single service → large, centered feature card with image --}}
            @php $service = $services->first(); @endphp
            <div class="mx-auto mt-12 max-w-4xl">
                <a href="{{ $service->getUrl($locale) }}" class="card group grid overflow-hidden transition md:grid-cols-2">
                    <div class="relative min-h-[260px] bg-brand-600">
                        @if ($service->image)
                            <img src="{{ Storage::disk('public')->url($service->image) }}"
                                 alt="{{ $service->getTranslation('image_alt', $locale, false) ?: $service->getTranslation('title', $locale) }}"
                                 class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <div class="flex h-full items-center justify-center text-white/90">
                                @if ($service->icon)
                                    @svg($service->icon, 'h-20 w-20')
                                @else
                                    <svg class="h-20 w-20" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="p-8 lg:p-10">
                        <div class="mb-5 inline-flex h-12 w-12 items-center justify-center bg-brand-50 text-brand-700">
                            @if ($service->icon)
                                @svg($service->icon, 'h-6 w-6')
                            @else
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            @endif
                        </div>
                        <h3 class="text-2xl font-black leading-tight text-slate-900 transition group-hover:text-brand-700 lg:text-3xl">{{ $service->getTranslation('title', $locale) }}</h3>
                        <p class="mt-4 leading-8 text-slate-600">{{ $service->getTranslation('short_description', $locale, false) }}</p>
                        <span class="btn-primary mt-7 inline-flex">{{ __('site.services.view_and_quote') }}</span>
                    </div>
                </a>
            </div>
        @else
            {{-- Multiple services → responsive grid, each with its image --}}
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 {{ $services->count() === 2 ? 'lg:mx-auto lg:max-w-4xl' : '' }}">
                @foreach ($services as $service)
                    <a href="{{ $service->getUrl($locale) }}" class="card group overflow-hidden transition hover:-translate-y-1">
                        <div class="relative aspect-[4/3] bg-brand-600">
                            @if ($service->image)
                                <img src="{{ Storage::disk('public')->url($service->image) }}"
                                     alt="{{ $service->getTranslation('image_alt', $locale, false) ?: $service->getTranslation('title', $locale) }}"
                                     class="absolute inset-0 h-full w-full object-cover">
                            @else
                                <div class="flex h-full items-center justify-center text-white/90">
                                    @if ($service->icon)
                                        @svg($service->icon, 'h-12 w-12')
                                    @else
                                        <svg class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="p-7">
                            <h3 class="mb-2 text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $service->getTranslation('title', $locale) }}</h3>
                            <p class="text-sm leading-7 text-slate-500">{{ $service->getTranslation('short_description', $locale, false) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
        @if ($services->isNotEmpty())
            <div class="mt-10">
                <a href="{{ route('services.index', ['locale' => $locale]) }}" class="btn-outline">{{ __('site.home.view_all_services') }}</a>
            </div>
        @endif
        </div>
    </section>

    {{-- About preview --}}
    @if ($aboutPage)
        @php
            $aboutRaw = $aboutPage->getTranslation('body', $locale) ?: $aboutPage->getTranslation('excerpt', $locale, false);
            // Space out block tags so stripped paragraphs/headings don't run together.
            $aboutText = \Illuminate\Support\Str::limit(
                trim(preg_replace('/\s+/', ' ', strip_tags(str_replace('<', ' <', (string) $aboutRaw)))),
                470
            );
        @endphp
        <section class="border-t border-slate-200 bg-slate-50 py-20 lg:py-24">
            <div class="container-site grid items-center gap-10 lg:grid-cols-2">
                @if ($aboutPage->featured_image)
                    <img src="{{ Storage::disk('public')->url($aboutPage->featured_image) }}"
                         alt="{{ $aboutPage->getTranslation('featured_image_alt', $locale, false) ?: $aboutPage->getTranslation('title', $locale) }}"
                         class="w-full object-cover">
                @else
                    <div class="flex aspect-[4/3] items-center justify-center bg-brand-600 text-white">
                        <svg class="h-20 w-20 opacity-90" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M9 17h.01M15 9h.01M15 13h.01M15 17h.01"/></svg>
                    </div>
                @endif
                <div>
                    @include('partials.section-head', [
                        'title' => $aboutPage->getTranslation('title', $locale),
                    ])
                    <p class="mt-4 leading-8 text-slate-600">{{ $aboutText }}</p>
                    <ul class="mt-6 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        @foreach (__('site.home.about_points') as $point)
                            <li class="flex items-center gap-2.5 text-sm font-medium text-slate-700">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ $aboutPage->getUrl($locale) }}" class="btn-outline mt-8">{{ __('site.common.read_more') }}</a>
                </div>
            </div>
        </section>
    @endif

    {{-- Latest articles --}}
    @if ($featured->isNotEmpty() || $latest->isNotEmpty())
        <section class="border-t border-slate-200 bg-white py-20 lg:py-24">
            <div class="container-site">
                <div class="mb-10 flex items-end justify-between gap-6">
                    @include('partials.section-head', [
                        'title' => __('site.home.latest_heading'),
                        'sub' => __('site.home.latest_sub'),
                    ])
                    <a href="{{ route('articles.index', ['locale' => $locale]) }}" class="shrink-0 text-sm font-semibold text-brand-700 hover:underline">{{ __('site.common.view_all') }}</a>
                </div>
                <div class="snap-rail grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featured->concat($latest)->take(3) as $article)
                        @include('partials.article-card', ['article' => $article])
                    @endforeach
                </div>
            </div>
        </section>
    @endif


    {{-- CTA — full-bleed brand block, the loudest surface on the page and the
         last thing before the footer, so the page ends on a colour change. --}}
    <section class="bg-brand-700">
        <div class="container-site relative overflow-hidden px-8 py-16 text-center text-white sm:px-16 lg:py-20">
            <h2 class="text-2xl font-extrabold sm:text-3xl">{{ __('site.home.cta_title') }}</h2>
            <p class="mx-auto mt-3 max-w-2xl text-brand-100">{{ __('site.home.cta_sub') }}</p>
            {{-- The form, plus the two ways people here actually prefer to
                 start: a call or a WhatsApp message. Each shows only when its
                 number is set in the panel. --}}
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('quote', ['locale' => $locale]) }}" class="btn-pulse btn-pulse-light inline-flex bg-white px-6 py-3 text-sm font-bold text-brand-700 transition hover:bg-brand-50">{{ __('site.home.cta_quote') }}</a>
                @if ($ctaTel)
                    <a href="tel:{{ $ctaTel }}" class="inline-flex items-center gap-2 border border-white/40 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        {{ __('site.home.cta_call') }}
                    </a>
                @endif
                @if ($ctaWhatsapp)
                    <a href="https://wa.me/{{ $ctaWhatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 border border-white/40 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0012.05 0zm0 21.785a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 5.45 0 9.884 4.434 9.881 9.888-.003 5.45-4.437 9.884-9.885 9.884z"/></svg>
                        {{ __('site.home.cta_whatsapp') }}
                    </a>
                @endif
            </div>
            <p class="mt-5 text-sm text-brand-100">{{ __('site.home.cta_reply') }}</p>
        </div>
    </section>
@endsection
