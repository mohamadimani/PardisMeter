@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $rtl = $isFa || $isAr;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $arrow = 'h-4 w-4 ' . ($rtl ? '' : 'rotate-180');
    $hasStats = ($projectStats['projects'] ?? 0) > 0;
    $showcaseProject = $featuredProjects->first(fn ($project) => filled($project->cover_image));
    $latestArticles = \App\Models\Article::query()
        ->published()
        ->translatedIn()
        ->with('category')
        ->latest('published_at')
        ->take(5)
        ->get();
@endphp

@section('content')
    {{-- Hero --}}
    <section class="pardis-home-hero relative isolate overflow-hidden text-white">
        <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
            <div class="pardis-home-hero__grid absolute inset-0"></div>
            <div class="absolute -top-44 end-[8%] h-[28rem] w-[28rem] rounded-full bg-[#5BC0DE]/10 blur-3xl"></div>
            <div class="absolute -bottom-48 start-[5%] h-[32rem] w-[32rem] rounded-full bg-[#D97706]/20 blur-3xl"></div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-[#F4D6B0]/60 to-transparent"></div>
        </div>

        <div class="container-site grid items-center gap-12 pt-12 {{ $hasStats ? 'pb-28' : 'pb-16' }} lg:grid-cols-[1.05fr_.95fr] lg:gap-14 lg:pt-20">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-[#F4D6B0]/40 bg-[#1C3541]/80 px-4 py-2 text-xs font-bold text-[#F4D6B0] shadow-lg shadow-black/10 backdrop-blur">
                    <span class="h-2 w-2 rounded-full bg-[#D97706] shadow-[0_0_14px_rgba(217,119,6,.8)]"></span>
                    {{ $label('پردیس متر | ویترین پروژه‌های ملکی', 'Pardis Meter | Property Project Showcase', 'پردیس متر | واجهة المشاريع العقارية') }}
                </span>

                <h1 class="mt-6 font-display text-3xl font-black leading-[1.65] text-white sm:text-4xl lg:text-5xl">
                    <span class="block">{{ $label('سرمایه‌گذاری متری در ملک؛', 'Metre-by-metre property investment.', 'استثمار عقاري بالمتر؛') }}</span>
                    <span class="mt-1 block bg-gradient-to-l from-[#D97706] via-[#F4D6B0] to-[#F4D6B0] bg-clip-text text-transparent">{{ $label('از یک متر شروع کنید', 'Start from one square metre.', 'ابدأ من متر مربع واحد') }}</span>
                </h1>

                <p class="mt-5 max-w-xl text-sm leading-8 text-slate-200 sm:text-base">
                    {{ $label('پروژه را انتخاب کنید، متراژ یا مبلغ را محاسبه و درخواست ثبت کنید و در پنل شخصی‌تان پیگیری کنید. پرداخت پس از تکمیل بررسی‌های حقوقی و مالی فعال می‌شود.', 'Building specifications, units, images and construction status for each project, laid out clearly before you get in touch.', 'مواصفات المباني والوحدات والصور وحالة البناء لكل مشروع، في صفحة واضحة ومنظمة قبل أي تواصل.') }}
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-l from-[#D97706] to-[#F4D6B0] px-7 py-3.5 text-sm font-extrabold text-[#0B132B] shadow-lg shadow-[#D97706]/25 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#D97706]/30">
                        {{ $label('انتخاب پروژه و سرمایه‌گذاری', 'Choose a project', 'اختر مشروعاً') }}
                        <x-heroicon-o-arrow-left class="{{ $arrow }}" />
                    </a>
                    <a href="{{ route('investor.panel', ['locale' => $locale]) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#F4D6B0]/40 bg-white/5 px-7 py-3.5 text-sm font-extrabold text-white backdrop-blur transition hover:-translate-y-0.5 hover:border-[#F4D6B0] hover:bg-white/10">
                        {{ $label('ورود به پنل سرمایه‌گذار', 'Investor panel', 'لوحة المستثمر') }}
                    </a>
                </div>

                <ul class="mt-9 flex flex-col gap-3 text-xs font-bold text-[#F4D6B0]/90 sm:flex-row sm:flex-wrap sm:gap-x-6 sm:text-sm">
                    @foreach ([
                        $label('محاسبه آنی متراژ و مبلغ', 'Instant area and amount calculation', 'حساب فوري للمساحة والمبلغ'),
                        $label('پنل شخصی و کد پیگیری', 'Personal panel and reference code', 'لوحة شخصية ورمز متابعة'),
                        $label('گفت‌وگو با تیم پردیس متر', 'Talk to the Pardis Meter team', 'تحدث مع فريق پردیس متر'),
                    ] as $trust)
                        <li class="flex items-center gap-2">
                            <x-heroicon-o-check-circle class="h-5 w-5 shrink-0 text-[#D97706]" />
                            <span>{{ $trust }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative">
                <div class="overflow-hidden rounded-3xl border border-[#F4D6B0]/35 bg-[#0B132B] shadow-2xl shadow-black/40 ring-1 ring-white/10">
                    <div class="homepage-image-slider group relative h-[320px] overflow-hidden bg-slate-900 sm:h-[400px] lg:h-[460px]"
                         data-home-slider
                         role="region"
                         aria-roledescription="carousel"
                         aria-label="{{ $label('اسلایدر پروژه‌های پردیس متر', 'Pardis Meter project slider', 'عارض مشاريع پردیس متر') }}"
                         tabindex="0">
                        @if (($liveVisitors ?? 0) > 0)
                            <div class="absolute end-5 top-5 z-20 inline-flex items-center gap-2 rounded-full border border-[#F4D6B0]/35 bg-[#0B132B]/85 px-3.5 py-2 text-[11px] font-bold text-white shadow-lg backdrop-blur">
                                <span class="relative flex h-2.5 w-2.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#D97706] opacity-60"></span>
                                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-[#D97706]"></span>
                                </span>
                                <strong class="text-[#F4D6B0]">{{ number_format($liveVisitors) }}</strong>
                                <span>{{ $label('بازدیدکننده در ۵ دقیقه اخیر', 'visitors in the last 5 minutes', 'زائرون خلال آخر ٥ دقائق') }}</span>
                            </div>
                        @endif

                        @foreach ($homepageSlides as $index => $slide)
                            <figure class="absolute inset-0 transition-opacity duration-700 ease-in-out {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                                    data-home-slide="{{ $index }}"
                                    aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <img src="{{ $slide['url'] }}"
                                     alt="{{ $slide['alt'] ?: $label('پروژه‌های ملکی پردیس متر', 'Pardis Meter property projects', 'مشاريع پردیس متر العقارية') }}"
                                     class="absolute inset-0 h-full w-full object-cover"
                                     onerror="this.onerror=null;this.src='{{ asset('images/homepage-slider-fallback.svg') }}';"
                                     @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent"></div>

                                <figcaption class="absolute inset-x-0 bottom-0 z-10 px-6 pb-12 pt-20 text-start text-white sm:px-8">
                                    <p class="text-lg font-black leading-8 drop-shadow sm:text-xl">
                                        {{ filled($slide['title']) ? $slide['title'] : $label('پروژه‌های ملکی را شفاف‌تر بشناسید', 'Discover property projects with clarity', 'اكتشف المشاريع العقارية بوضوح') }}
                                    </p>
                                    <p class="mt-1 max-w-md text-xs leading-7 text-white/85 drop-shadow sm:text-sm">
                                        {{ filled($slide['caption']) ? $slide['caption'] : $label('مشخصات ساختمان‌ها و واحدهای معرفی‌شده را در یک نگاه بررسی کنید.', 'Explore building specifications and listed units in one place.', 'استكشف مواصفات المباني والوحدات المعروضة في مكان واحد.') }}
                                    </p>
                                </figcaption>
                            </figure>
                        @endforeach

                        <button type="button"
                                data-home-slider-prev
                                aria-label="{{ $label('اسلاید قبلی', 'Previous slide', 'الشريحة السابقة') }}"
                                class="absolute start-3 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-[#F4D6B0]/50 bg-[#0B132B]/65 text-2xl text-[#F4D6B0] shadow-lg backdrop-blur transition hover:bg-[#D97706] hover:text-[#0B132B]">
                            {{ $rtl ? '›' : '‹' }}
                        </button>
                        <button type="button"
                                data-home-slider-next
                                aria-label="{{ $label('اسلاید بعدی', 'Next slide', 'الشريحة التالية') }}"
                                class="absolute end-3 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-[#F4D6B0]/50 bg-[#0B132B]/65 text-2xl text-[#F4D6B0] shadow-lg backdrop-blur transition hover:bg-[#D97706] hover:text-[#0B132B]">
                            {{ $rtl ? '‹' : '›' }}
                        </button>

                        <div class="absolute inset-x-0 bottom-5 z-20 flex justify-center gap-2" data-home-slider-dots>
                            @foreach ($homepageSlides as $index => $slide)
                                <button type="button"
                                        data-home-slider-dot="{{ $index }}"
                                        aria-label="{{ $label('نمایش اسلاید', 'Show slide', 'عرض الشريحة') }} {{ $index + 1 }}"
                                        aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                        class="h-2.5 rounded-full transition-all {{ $index === 0 ? 'w-7 bg-white' : 'w-2.5 bg-white/55' }}">
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($hasStats)
                    <div class="absolute -bottom-6 start-5 hidden items-center gap-3 rounded-2xl border border-[#F4D6B0]/70 bg-[#FFF8EF] px-4 py-3 text-[#0B132B] shadow-xl shadow-black/20 sm:flex">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F4D6B0] text-[#8D4B12]">
                            <x-heroicon-o-building-office-2 class="h-5 w-5" />
                        </span>
                        <span>
                            <strong class="block text-xl font-black leading-6">{{ number_format($projectStats['projects']) }}</strong>
                            <span class="block text-[11px] font-bold text-slate-500">{{ $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة') }}</span>
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Live catalogue stats --}}
    @if ($hasStats)
        <section class="relative z-10 -mt-12 [background:linear-gradient(to_bottom,transparent_3rem,#fff8ef_3rem)] pb-4">
            <div class="container-site">
                <div class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-[#E8D5BD] bg-[#E8D5BD] shadow-[0_20px_50px_rgba(11,19,43,.13)] lg:grid-cols-4">
                    @foreach ([
                        [$projectStats['projects'] ?? 0, $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة'), 'building'],
                        [$projectStats['units'] ?? 0, $label('واحد معرفی‌شده', 'Listed units', 'وحدات معروضة'), 'home'],
                        [$projectStats['under_construction'] ?? 0, $label('پروژه در حال ساخت', 'Under construction', 'مشاريع قيد الإنشاء'), 'tools'],
                        [$projectStats['completed'] ?? 0, $label('پروژه تکمیل‌شده', 'Completed projects', 'مشاريع مكتملة'), 'check'],
                    ] as $stat)
                        <div class="flex items-center gap-3 bg-[#FFF9F1] px-4 py-5 sm:px-6">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#F4D6B0]/70 text-[#8D4B12]">
                                @if ($stat[2] === 'building') <x-heroicon-o-building-office-2 class="h-5 w-5" />
                                @elseif ($stat[2] === 'home') <x-heroicon-o-home-modern class="h-5 w-5" />
                                @elseif ($stat[2] === 'tools') <x-heroicon-o-wrench-screwdriver class="h-5 w-5" />
                                @else <x-heroicon-o-check-circle class="h-5 w-5" /> @endif
                            </span>
                            <span class="min-w-0">
                                <strong class="block text-2xl font-black leading-7 text-slate-950" data-count-up="{{ (int) $stat[0] }}">{{ number_format($stat[0]) }}</strong>
                                <span class="mt-0.5 block text-[11px] font-bold leading-5 text-slate-500 sm:text-xs">{{ $stat[1] }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Participation paths --}}
    <section class="bg-[#FFFAF3] py-16 sm:py-20">
        <div class="container-site">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('مسیرهای آشنایی با مشارکت', 'WAYS TO PARTICIPATE', 'مسارات المشاركة') }}</p>
                <h2 class="mt-3 font-display text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">{{ $label('متری یا پروژه‌ای؛ مسیر خودتان را بشناسید', 'By the metre or by the project: know your path', 'بالمتر أو بالمشروع: اعرف مسارك') }}</h2>
                <p class="mt-4 text-sm leading-8 text-slate-600 sm:text-base">{{ $label('بسته به اندازه و هدف شما، دو مسیر برای آشنایی با مشارکت در پروژه‌ها در نظر گرفته شده است.', 'Depending on your scale and goals, two paths are being considered for taking part in projects.', 'بحسب حجمك وهدفك، هناك مساران قيد الدراسة للمشاركة في المشاريع.') }}</p>
            </div>

            <div class="mt-10 grid gap-5 lg:grid-cols-2">
                @foreach ([
                    [
                        'icon' => 'squares',
                        'title' => $label('مشارکت متری', 'Participation by the metre', 'مشاركة بالمتر'),
                        'desc' => $label('برای کسانی که می‌خواهند به‌جای یک واحد کامل، مشارکت در بخشی از یک پروژه را بر پایه متراژ بررسی کنند.', 'For those who want to explore taking part in a project by area rather than through a whole unit.', 'لمن يرغب في دراسة المشاركة في جزء من مشروع بحسب المساحة بدلاً من وحدة كاملة.'),
                        'points' => [
                            $label('آشنایی با مفهوم مشارکت بر پایه متراژ', 'Understand the idea of area-based participation', 'التعرف على فكرة المشاركة القائمة على المساحة'),
                            $label('بررسی اطلاعات پروژه پیش از هر گفت‌وگو', 'Review project information before any conversation', 'مراجعة معلومات المشروع قبل أي حديث'),
                            $label('مشاوره با تیم پردیس متر', 'Consult the Pardis Meter team', 'استشارة فريق پردیس متر'),
                        ],
                    ],
                    [
                        'icon' => 'building',
                        'title' => $label('مشارکت پروژه‌ای', 'Participation by the project', 'مشاركة بالمشروع'),
                        'desc' => $label('برای سرمایه‌گذارانی که به‌دنبال ورود در مقیاس بزرگ‌تر، روی کل یا بخش عمده‌ای از یک پروژه هستند.', 'For investors looking to take part at a larger scale, in a whole project or a major part of one.', 'للمستثمرين الباحثين عن دخول أوسع على مستوى مشروع كامل أو جزء كبير منه.'),
                        'points' => [
                            $label('بررسی کامل مشخصات و وضعیت ساخت پروژه', 'Full review of project specifications and construction status', 'مراجعة كاملة لمواصفات المشروع وحالة البناء'),
                            $label('گفت‌وگوی اختصاصی درباره چارچوب همکاری', 'A dedicated conversation about the framework of cooperation', 'حوار خاص حول إطار التعاون'),
                            $label('اطلاعات شفاف پیش از تصمیم', 'Clear information before you decide', 'معلومات واضحة قبل اتخاذ القرار'),
                        ],
                    ],
                ] as $path)
                    <article class="flex flex-col rounded-3xl border border-slate-200 bg-gradient-to-b from-white to-brand-50/60 p-7 shadow-soft transition hover:-translate-y-1 hover:border-brand-300 sm:p-9">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
                            @if ($path['icon'] === 'squares') <x-heroicon-o-squares-2x2 class="h-7 w-7" />
                            @else <x-heroicon-o-building-office-2 class="h-7 w-7" /> @endif
                        </span>
                        <h3 class="mt-6 text-xl font-black text-slate-950">{{ $path['title'] }}</h3>
                        <p class="mt-3 text-sm leading-8 text-slate-600">{{ $path['desc'] }}</p>
                        <ul class="mt-5 space-y-3 text-sm font-bold text-slate-700">
                            @foreach ($path['points'] as $point)
                                <li class="flex items-start gap-2">
                                    <x-heroicon-o-check-circle class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" />
                                    <span>{{ $point }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-7 inline-flex items-center gap-2 pt-1 text-sm font-extrabold text-brand-700 hover:underline">
                            {{ $label('درخواست مشاوره', 'Request a consultation', 'اطلب استشارة') }}
                            <x-heroicon-o-arrow-left class="{{ $arrow }}" />
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Featured projects --}}
    <section id="projects" class="bg-[#FBF2E7] py-16 sm:py-20">
        <div class="container-site">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('انتخاب پروژه‌ها', 'PROJECT COLLECTION', 'مجموعة المشاريع') }}</p>
                    <h2 class="mt-3 font-display text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">{{ $label('پروژه‌های ملکی', 'Property projects', 'المشاريع العقارية') }}</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-8 text-slate-600 sm:text-base">{{ $label('مشخصات هر پروژه را بررسی کنید و برای آشنایی بیشتر، وارد صفحه اختصاصی آن شوید.', 'Review each project and open its dedicated page to learn more.', 'راجع تفاصيل كل مشروع وانتقل إلى صفحته الخاصة لمعرفة المزيد.') }}</p>
                </div>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex h-10 min-h-0 w-fit shrink-0 self-start items-center justify-center gap-2 rounded-xl border border-brand-200 bg-white px-4 py-0 text-xs font-bold leading-none text-brand-700 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-400 hover:bg-brand-50 hover:shadow-md sm:self-end">
                    {{ $label('مشاهده همه پروژه‌ها', 'View all projects', 'عرض جميع المشاريع') }}
                    <x-heroicon-o-arrow-left class="{{ $arrow }}" />
                </a>
            </div>
            @if ($featuredProjects->isNotEmpty())
                <div class="home-rail-shell mt-9" data-home-rail>
                    <div class="home-rail-controls">
                        <span class="text-xs font-bold text-slate-500">{{ $label('۶ پروژه منتخب', '6 selected projects', '٦ مشاريع مختارة') }}</span>
                        <div class="flex items-center gap-2">
                            <button type="button" data-rail-prev aria-label="{{ $label('پروژه قبلی', 'Previous projects', 'المشاريع السابقة') }}" class="home-rail-arrow">‹</button>
                            <button type="button" data-rail-next aria-label="{{ $label('پروژه بعدی', 'Next projects', 'المشاريع التالية') }}" class="home-rail-arrow">›</button>
                        </div>
                    </div>
                    <div class="home-rail-track home-project-rail" data-rail-track tabindex="0" aria-label="{{ $label('پروژه‌های منتخب', 'Selected projects', 'المشاريع المختارة') }}">
                        @foreach ($featuredProjects as $project)
                            <div class="home-rail-item">
                                @include('partials.property-project-card', ['project' => $project, 'locale' => $locale])
                            </div>
                        @endforeach
                    </div>
                    <div class="home-rail-progress" aria-hidden="true"><span data-rail-progress></span></div>
                </div>
            @else
                <div class="mt-9 grid gap-5 rounded-2xl border border-dashed border-slate-300 bg-white p-8 sm:grid-cols-[auto_1fr] sm:items-center sm:p-10">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-heroicon-o-building-office-2 class="h-8 w-8" /></div>
                    <div>
                        <h3 class="text-lg font-black text-slate-900">{{ $label('پروژه‌ها در حال آماده‌سازی هستند', 'Projects are being prepared', 'المشاريع قيد الإعداد') }}</h3>
                        <p class="mt-2 text-sm leading-8 text-slate-600">{{ $label('به‌محض تکمیل و تأیید اطلاعات، پروژه‌ها در همین بخش نمایش داده می‌شوند. برای دریافت اطلاعات بیشتر با ما در ارتباط باشید.', 'Projects will appear here once their information is complete and approved. Contact us for further information.', 'ستظهر المشاريع هنا بعد استكمال معلوماتها واعتمادها. تواصل معنا لمزيد من المعلومات.') }}</p>
                        <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-4 inline-flex text-sm font-extrabold text-brand-700 hover:underline">{{ $label('ارتباط با پردیس متر', 'Contact Pardis Meter', 'تواصل مع پردیس متر') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Why Pardis Meter --}}
    <section class="bg-[#F7F9FC] py-12 sm:py-16">
        <div class="container-site">
            <div class="why-home-panel">
                <div class="why-home-copy">
                    <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('چرا پردیس متر؟', 'WHY PARDIS METER', 'لماذا پردیس متر؟') }}</p>
                    <h2 class="mt-3 font-display text-2xl font-black leading-[1.7] text-slate-950 sm:text-3xl">{{ $label('انتخاب آگاهانه، با تصویر روشن از هر پروژه', 'Make informed choices with a clear view of every project', 'اختر بوعي مع صورة واضحة عن كل مشروع') }}</h2>
                    <p class="mt-3 text-sm leading-8 text-slate-600">{{ $label('پیش از هر تصمیم، اطلاعات پروژه، مشخصات ساختمان و وضعیت واحدهای معرفی‌شده را یک‌جا ببینید؛ شفاف، قابل بررسی و در دسترس.', 'Explore project details, building information and listed units in one clear, accessible place before making a decision.', 'استكشف تفاصيل المشروع ومعلومات المبنى والوحدات المعروضة في مكان واحد واضح ومتاح قبل اتخاذ القرار.') }}</p>
                    <ul class="why-home-benefits">
                        <li><span>✓</span>{{ $label('اطلاعات و تصاویر اختصاصی هر پروژه', 'Dedicated information and images for every project', 'معلومات وصور مخصصة لكل مشروع') }}</li>
                        <li><span>✓</span>{{ $label('بررسی متراژ، قیمت و وضعیت ساخت', 'Review area, pricing and construction status', 'مراجعة المساحة والأسعار وحالة البناء') }}</li>
                        <li><span>✓</span>{{ $label('ثبت درخواست و پیگیری در پنل شخصی', 'Submit requests and follow them in your personal panel', 'تسجيل الطلبات ومتابعتها في لوحتك الشخصية') }}</li>
                    </ul>
                    <div class="why-home-stats">
                        <div class="why-home-stat">
                            <strong data-count-up="{{ (int) ($projectStats['active_projects'] ?? 0) }}">{{ number_format($projectStats['active_projects'] ?? 0) }}</strong>
                            <span>{{ $label('پروژه فعال', 'Active projects', 'مشاريع نشطة') }}</span>
                        </div>
                        <div class="why-home-stat">
                            <strong data-count-up="{{ (int) ($projectStats['projects'] ?? 0) }}">{{ number_format($projectStats['projects'] ?? 0) }}</strong>
                            <span>{{ $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة') }}</span>
                        </div>
                        <div class="why-home-stat">
                            <strong data-count-up="{{ (int) ($liveVisitors ?? 0) }}">{{ number_format($liveVisitors ?? 0) }}</strong>
                            <span>{{ $label('بازدید ۵ دقیقه اخیر', 'Visitors in the last 5 minutes', 'زوار آخر ٥ دقائق') }}</span>
                        </div>
                    </div>
                </div>
                <div class="why-home-visual">
                    @if ($showcaseProject)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($showcaseProject->cover_image) }}"
                             alt="{{ $showcaseProject->getTranslation('title', $locale) }}" loading="lazy">
                    @else
                        <div class="why-home-visual__fallback"><x-heroicon-o-building-office-2 class="h-20 w-20 text-white/80" /></div>
                    @endif
                    <div class="why-home-visual__shade"></div>
                    <div class="why-home-visual__caption">
                        <span>{{ $label('نگاهی به پروژه‌های پردیس متر', 'A closer look at Pardis Meter projects', 'نظرة أقرب على مشاريع پردیس متر') }}</span>
                        @if ($showcaseProject)
                            <strong>{{ $showcaseProject->getTranslation('title', $locale) }}</strong>
                        @else
                            <strong>{{ $label('فرصت‌های ملکی را بهتر بشناسید', 'Discover property opportunities', 'اكتشف الفرص العقارية') }}</strong>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Steps --}}
    <section class="bg-[#F4E7D7] py-16 sm:py-20">
        <div class="container-site">
            <div class="mb-10 max-w-2xl">
                <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('مسیر آشنایی با پروژه', 'HOW TO EXPLORE', 'كيف تستكشف المشاريع') }}</p>
                <h2 class="mt-3 font-display text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">{{ $label('از انتخاب پروژه تا پنل شخصی، در چهار قدم.', 'From browsing to more information in three steps.', 'من التصفح إلى طلب المعلومات في ثلاث خطوات.') }}</h2>
            </div>
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    [$label('انتخاب پروژه', 'Choose a project', 'اختر مشروعاً'), $label('از میان پروژه‌های در حال سرمایه‌پذیری، پروژه موردنظر را انتخاب کنید.', 'Choose a project that is open for investment.', 'اختر مشروعاً مفتوحاً للاستثمار.')],
                    [$label('محاسبه متراژ یا مبلغ', 'Calculate area or amount', 'احسب المساحة أو المبلغ'), $label('متراژ یا مبلغ را وارد کنید تا قیمت بر اساس نرخ هر متر محاسبه شود.', 'Enter an area or amount and the price is calculated from the per-metre rate.', 'أدخل المساحة أو المبلغ ليُحسب السعر وفق سعر المتر.')],
                    [$label('ثبت‌نام و ورود به پنل', 'Sign up and open your panel', 'سجّل وادخل إلى لوحتك'), $label('درخواست شما با کد پیگیری در پنل ثبت می‌شود. در این مرحله هیچ مبلغی دریافت نمی‌شود.', 'Your request is saved with a reference code in your panel. Nothing is charged at this stage.', 'يُسجَّل طلبك برمز متابعة في لوحتك. لا يُحصَّل أي مبلغ في هذه المرحلة.')],
                    [$label('پیگیری سرمایه‌گذاری', 'Track your investment', 'تابع استثمارك'), $label('در پنل شخصی، درخواست‌ها، متراژ و پیشرفت ساخت پروژه‌هایتان را ببینید.', 'In your panel, follow your requests, area and construction progress.', 'تابع في لوحتك طلباتك ومساحتك وتقدم بناء مشاريعك.')],
                ] as $index => $step)
                    <article class="relative rounded-3xl border border-brand-100 bg-white p-7 shadow-soft">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-600 text-lg font-black text-white shadow-lg shadow-brand-600/25">{{ $index + 1 }}</span>
                        <h3 class="mt-5 text-lg font-black text-slate-900">{{ $step[0] }}</h3>
                        <p class="mt-3 text-sm leading-8 text-slate-600">{{ $step[1] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Latest articles and customer testimonials --}}
    <section class="bg-[#F3F6FA] py-12 sm:py-16">
        <div class="container-site">
            <div class="home-community-layout">
                <div class="home-community-articles">
                    <div class="home-community-heading">
                        <div>
                            <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('تازه‌ترین نوشته‌ها', 'LATEST ARTICLES', 'أحدث المقالات') }}</p>
                            <h2 class="mt-2 text-xl font-black text-slate-950 sm:text-2xl">{{ $label('آخرین اخبار و مقالات', 'News and articles', 'آخر الأخبار والمقالات') }}</h2>
                        </div>
                        <a href="{{ route('articles.index', ['locale' => $locale]) }}" class="home-community-link">{{ $label('همه مقالات', 'All articles', 'كل المقالات') }} <x-heroicon-o-arrow-left class="{{ $arrow }}" /></a>
                    </div>
                    @if ($latestArticles->isNotEmpty())
                        <div class="home-rail-shell" data-home-rail>
                            <div class="home-rail-controls">
                                <span class="text-xs font-bold text-slate-500">{{ $label('۵ نوشته تازه؛ ۳ نمایش هم‌زمان', '5 latest; 3 visible at a time', '٥ مقالات؛ ٣ ظاهرة معاً') }}</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" data-rail-prev aria-label="{{ $label('نوشته‌های قبلی', 'Previous articles', 'المقالات السابقة') }}" class="home-rail-arrow">‹</button>
                                    <button type="button" data-rail-next aria-label="{{ $label('نوشته‌های بعدی', 'Next articles', 'المقالات التالية') }}" class="home-rail-arrow">›</button>
                                </div>
                            </div>
                            <div class="home-rail-track home-article-rail" data-rail-track tabindex="0" aria-label="{{ $label('تازه‌ترین نوشته‌ها', 'Latest articles', 'أحدث المقالات') }}">
                                @foreach ($latestArticles as $article)
                                    @php
                                        $articleImage = $article->featured_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image) : null;
                                        $articleTitle = $article->getTranslation('title', $locale);
                                    @endphp
                                    <div class="home-rail-item">
                                        <article class="home-article-mini">
                                            <a href="{{ $article->getUrl($locale) }}" class="home-article-mini__image">
                                                @if ($articleImage)
                                                    <img src="{{ $articleImage }}" alt="{{ $article->getTranslation('featured_image_alt', $locale, false) ?: $articleTitle }}" loading="lazy">
                                                @else
                                                    <span><x-heroicon-o-newspaper class="h-9 w-9" /></span>
                                                @endif
                                            </a>
                                            <div class="home-article-mini__body">
                                                <time>{{ \App\Support\LocalizedDate::format($article->published_at) }}</time>
                                                <h3><a href="{{ $article->getUrl($locale) }}">{{ $articleTitle }}</a></h3>
                                                <a href="{{ $article->getUrl($locale) }}" class="home-article-mini__more">{{ $label('ادامه مطلب', 'Read more', 'اقرأ المزيد') }} <x-heroicon-o-arrow-left class="{{ $arrow }}" /></a>
                                            </div>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                            <div class="home-rail-progress" aria-hidden="true"><span data-rail-progress></span></div>
                        </div>
                    @else
                        <div class="home-community-empty">{{ $label('مقاله‌ای برای نمایش منتشر نشده است.', 'No articles have been published yet.', 'لا توجد مقالات منشورة للعرض بعد.') }}</div>
                    @endif
                </div>
                <div class="home-community-testimonials">
                    <div class="home-community-heading">
                        <div>
                            <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('تجربه همراهان ما', 'CLIENT STORIES', 'تجارب عملائنا') }}</p>
                            <h2 class="mt-2 text-xl font-black text-slate-950 sm:text-2xl">{{ $label('نظرات مشتریان', 'Customer testimonials', 'آراء العملاء') }}</h2>
                        </div>
                        @if ($testimonials->count() > 1)
                            <div class="flex items-center gap-2">
                                <button type="button" data-testimonial-prev class="home-rail-arrow" aria-label="{{ $label('نظر قبلی', 'Previous testimonial', 'الرأي السابق') }}">‹</button>
                                <button type="button" data-testimonial-next class="home-rail-arrow" aria-label="{{ $label('نظر بعدی', 'Next testimonial', 'الرأي التالي') }}">›</button>
                            </div>
                        @endif
                    </div>
                    <div class="home-testimonial-panel" data-testimonial-slider>
                        @forelse ($testimonials as $index => $testimonial)
                            @php
                                $testimonialQuote = $testimonial->getTranslation('quote', $locale, false)
                                    ?: $testimonial->getTranslation('quote', config('locales.default', 'fa'), false);
                                $testimonialRole = $testimonial->getTranslation('role', $locale, false);
                                $rating = min(5, max(1, (int) $testimonial->rating));
                            @endphp
                            <article class="home-testimonial-slide {{ $index === 0 ? 'is-active' : '' }}" data-testimonial-slide="{{ $index }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <div class="home-testimonial-quote-mark">“</div>
                                <p class="home-testimonial-quote">{{ $testimonialQuote }}</p>
                                <div class="home-testimonial-bottom">
                                    <div class="home-testimonial-person">
                                        <span class="home-testimonial-avatar">{{ mb_substr(trim($testimonial->name), 0, 1, 'UTF-8') }}</span>
                                        <span>
                                            <strong>{{ $testimonial->name }}</strong>
                                            <small>{{ $testimonialRole ?: $label('همراه پردیس متر', 'Pardis Meter client', 'عميل پردیس متر') }}</small>
                                        </span>
                                    </div>
                                    <div class="home-testimonial-stars" aria-label="{{ $rating }} / 5">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <span class="{{ $star <= $rating ? 'is-filled' : '' }}">★</span>
                                        @endfor
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="home-testimonial-empty">
                                <span class="home-testimonial-avatar"><x-heroicon-o-chat-bubble-left-right class="h-6 w-6" /></span>
                                <strong>{{ $label('هنوز نظری برای نمایش ثبت نشده است', 'No testimonials have been published yet', 'لم تُنشر آراء بعد') }}</strong>
                                <p>{{ $label('به‌محض ثبت و فعال‌سازی دیدگاه‌های مشتریان، آن‌ها در همین بخش نمایش داده می‌شوند.', 'Approved customer feedback will appear here as soon as it is added.', 'ستظهر آراء العملاء المعتمدة هنا فور إضافتها.') }}</p>
                            </div>
                        @endforelse
                    </div>
                    @if ($testimonials->count() > 1)
                        <div class="home-testimonial-dots" data-testimonial-dots>
                            @foreach ($testimonials as $index => $testimonial)
                                <button type="button" data-testimonial-dot="{{ $index }}" aria-label="{{ $label('نمایش نظر', 'Show testimonial', 'عرض الرأي') }} {{ $index + 1 }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Closing call to action --}}
    <section class="relative isolate overflow-hidden bg-[#0B132B] py-14 text-white sm:py-16">
        <div class="pointer-events-none absolute -top-24 right-0 -z-10 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl" aria-hidden="true"></div>
        <div class="container-site flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-black tracking-[.16em] text-brand-200">{{ $label('در کنار شما هستیم', 'WE ARE HERE TO HELP', 'نحن هنا لمساعدتك') }}</p>
                <h2 class="mt-3 font-display text-3xl font-black leading-relaxed text-white sm:text-4xl">{{ $label('درباره یک پروژه سؤال دارید؟', 'Have a question about a project?', 'هل لديك سؤال حول أحد المشاريع؟') }}</h2>
                <p class="mt-3 text-sm leading-8 text-slate-300">{{ $label('برای دریافت اطلاعات تکمیلی یا هماهنگی گفت‌وگو، با پردیس متر در ارتباط باشید.', 'Contact Pardis Meter to request further information or arrange a conversation.', 'تواصل مع پردیس متر لطلب معلومات إضافية أو تنسيق محادثة.') }}</p>
            </div>
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-500 px-7 py-4 text-sm font-extrabold text-white shadow-lg shadow-brand-950/40 transition hover:-translate-y-0.5 hover:bg-brand-400">
                {{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}
                <x-heroicon-o-arrow-left class="{{ $arrow }}" />
            </a>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="bg-[#FFFAF3] py-16 sm:py-20">
        <div class="container-site grid gap-10 lg:grid-cols-[.8fr_1.2fr] lg:gap-16">
            <div>
                <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('پرسش‌های متداول', 'FAQ', 'الأسئلة الشائعة') }}</p>
                <h2 class="mt-3 font-display text-3xl font-black leading-[1.6] text-slate-950 sm:text-4xl">{{ $label('پیش از شروع، این‌ها را بدانید', 'Good to know before you start', 'أمور تستحق المعرفة قبل البدء') }}</h2>
                <p class="mt-4 text-sm leading-8 text-slate-600">{{ $label('پاسخ روشن به رایج‌ترین پرسش‌ها درباره این وب‌سایت و پروژه‌ها.', 'Clear answers to the most common questions about this website and its projects.', 'إجابات واضحة عن أكثر الأسئلة شيوعاً حول هذا الموقع ومشاريعه.') }}</p>
            </div>
            <div class="space-y-3">
                @foreach ([
                    [$label('آیا از طریق این وب‌سایت می‌توانم سرمایه‌گذاری کنم؟', 'Can I invest through this website?', 'هل يمكنني الاستثمار عبر هذا الموقع؟'), $label('می‌توانید درخواست سرمایه‌گذاری ثبت کنید و در پنل خود پیگیری کنید، اما پرداخت آنلاین هنوز فعال نیست و تا پایان بررسی‌های حقوقی و مالی هیچ مبلغی دریافت نمی‌شود.', 'You can submit an investment request and follow it in your panel, but online payment is not active yet and nothing is charged until legal and financial review is complete.', 'يمكنك تسجيل طلب استثمار ومتابعته في لوحتك، لكن الدفع الإلكتروني غير مفعّل بعد ولا يُحصَّل أي مبلغ قبل اكتمال المراجعة القانونية والمالية.')],
                    [$label('آیا بازدهی مشخصی وعده داده می‌شود؟', 'Is any specific return promised?', 'هل يتم الوعد بعائد محدد؟'), $label('خیر. اطلاعات این وب‌سایت وعده یا تضمین بازدهی نیست و صرفاً مشخصات ثبت‌شده پروژه‌ها را نمایش می‌دهد.', 'No. The information on this website is not a promise or guarantee of returns; it only shows recorded project details.', 'لا. المعلومات في هذا الموقع ليست وعداً أو ضماناً بعائد، وإنما تعرض بيانات المشاريع المسجلة فقط.')],
                    [$label('اطلاعات هر پروژه شامل چه مواردی است؟', 'What does each project page include?', 'ماذا تتضمن صفحة كل مشروع؟'), $label('نوع کاربری، موقعیت، متراژ، تصاویر، اطلاعات واحدهای معرفی‌شده و وضعیت ساخت ثبت‌شده.', 'Property type, location, area, images, listed unit details and the recorded construction status.', 'نوع العقار والموقع والمساحة والصور وتفاصيل الوحدات المعروضة وحالة البناء المسجلة.')],
                    [$label('چطور با تیم پردیس متر در ارتباط باشم؟', 'How do I reach the Pardis Meter team?', 'كيف أتواصل مع فريق پردیس متر؟'), $label('از صفحه «ارتباط با ما» درخواست خود را ثبت کنید تا با شما در ارتباط باشیم.', 'Submit your request from the Contact page and we will get back to you.', 'أرسل طلبك من صفحة «تواصل معنا» وسنعود إليك.')],
                ] as $faq)
                    <details class="group rounded-2xl border border-slate-200 bg-white p-5 transition open:border-brand-200 open:shadow-soft">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-black text-slate-900 sm:text-base [&::-webkit-details-marker]:hidden">
                            <span>{{ $faq[0] }}</span>
                            <x-heroicon-o-chevron-down class="h-5 w-5 shrink-0 text-brand-700 transition group-open:rotate-180" />
                        </summary>
                        <p class="mt-3 text-sm leading-8 text-slate-600">{{ $faq[1] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

@endsection
