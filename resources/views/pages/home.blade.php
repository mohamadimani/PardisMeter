@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $heroProject = $featuredProjects->first();
    $heroCover = $heroProject?->cover_image
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($heroProject->cover_image)
        : null;
@endphp




@section('content')
    <section class="pardis-home-hero relative isolate overflow-hidden">
        <div class="pardis-home-hero__orb pardis-home-hero__orb--one" aria-hidden="true"></div>
        <div class="pardis-home-hero__orb pardis-home-hero__orb--two" aria-hidden="true"></div>
        <div class="container-site relative grid items-center gap-10 py-12 sm:py-16 lg:min-h-[610px] lg:grid-cols-2 lg:gap-16 lg:py-20">
            <div class="relative z-10 max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-brand-100 bg-white px-4 py-2 text-xs font-extrabold text-brand-700 shadow-sm">
                    <span class="h-2 w-2 rounded-full bg-brand-500"></span>
                    {{ $label('پلتفرم معرفی و بررسی پروژه‌های ملکی', 'PROPERTY PROJECTS PLATFORM', 'منصة استكشاف المشاريع العقارية') }}
                </div>
                <h1 class="mt-7 max-w-2xl text-4xl font-black leading-[1.55] tracking-tight text-slate-950 sm:text-5xl lg:text-[3.55rem]">
                    {{ $label('خانه‌ای برای شناخت بهتر فرصت‌های ملکی', 'A clearer way to explore property projects', 'طريقة أوضح لاستكشاف المشاريع العقارية') }}
                </h1>
                <p class="mt-6 max-w-xl text-base leading-8 text-slate-600 sm:text-lg sm:leading-9">
                    {{ $label('در پردیس متر، پروژه‌های ملکی و اطلاعات هر ساختمان را یک‌جا ببینید؛ از موقعیت و مشخصات فنی تا تصاویر، امکانات و واحدهای معرفی‌شده.', 'Explore property projects in one place, from location and specifications to imagery, amenities and listed units.', 'استكشف المشاريع العقارية في مكان واحد، من الموقع والمواصفات إلى الصور والمرافق والوحدات المعروضة.') }}
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700">
                        {{ $label('مشاهده پروژه‌ها', 'Explore projects', 'استكشف المشاريع') }}
                        <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                    </a>
                    <a href="{{ route('contact', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-6 py-3.5 text-sm font-extrabold text-slate-700 transition hover:border-brand-300 hover:text-brand-700">
                        {{ $label('درخواست اطلاعات', 'Request information', 'طلب المعلومات') }}
                    </a>
                </div>
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-xs font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-2"><x-heroicon-o-check-badge class="h-4 w-4 text-brand-600" />{{ $label('مشخصات پروژه در یک نگاه', 'Project details at a glance', 'تفاصيل المشروع بنظرة واحدة') }}</span>
                    <span class="inline-flex items-center gap-2"><x-heroicon-o-photo class="h-4 w-4 text-brand-600" />{{ $label('تصاویر و اطلاعات واحدها', 'Images and unit information', 'الصور ومعلومات الوحدات') }}</span>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[570px] lg:me-0">
                <div class="pardis-home-visual relative overflow-hidden rounded-[26px] bg-white p-3 shadow-[0_30px_90px_rgba(29,78,216,.16)] sm:p-4">
                    <div class="relative aspect-[5/4.7] overflow-hidden rounded-[19px] bg-slate-200" data-home-slider>
                        @if ($sliderImages->isNotEmpty())
                            @foreach ($sliderImages as $index => $slide)
                                <figure class="absolute inset-0 transition-opacity duration-700 {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}" data-home-slide="{{ $index }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                    <img src="{{ $slide->getUrl() }}" alt="{{ $slide->altText($locale) }}" class="h-full w-full object-cover" @if ($index !== 0) loading="lazy" @endif>
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/65 via-slate-950/5 to-transparent"></div>
                                    @if ($slide->getTranslation('title', $locale, false) || $slide->getTranslation('caption', $locale, false))
                                        <figcaption class="absolute inset-x-0 bottom-0 z-10 p-6 text-white">
                                            @if ($slide->getTranslation('title', $locale, false)) <span class="block text-xl font-black">{{ $slide->getTranslation('title', $locale, false) }}</span> @endif
                                            @if ($slide->getTranslation('caption', $locale, false)) <span class="mt-1 block text-sm text-white/85">{{ $slide->getTranslation('caption', $locale, false) }}</span> @endif
                                        </figcaption>
                                    @endif
                                </figure>
                            @endforeach
                            @if ($sliderImages->count() > 1)
                                <button type="button" data-home-slider-prev aria-label="{{ $label('اسلاید قبلی', 'Previous slide', 'الشريحة السابقة') }}" class="absolute start-4 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-800 shadow-lg transition hover:bg-white">‹</button>
                                <button type="button" data-home-slider-next aria-label="{{ $label('اسلاید بعدی', 'Next slide', 'الشريحة التالية') }}" class="absolute end-4 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-800 shadow-lg transition hover:bg-white">›</button>
                                <div class="absolute inset-x-0 bottom-4 z-20 flex justify-center gap-2" data-home-slider-dots>
                                    @foreach ($sliderImages as $index => $slide)
                                        <button type="button" data-home-slider-dot="{{ $index }}" aria-label="{{ $label('نمایش اسلاید', 'Show slide', 'عرض الشريحة') }} {{ $index + 1 }}" class="h-2.5 rounded-full transition-all {{ $index === 0 ? 'w-7 bg-white' : 'w-2.5 bg-white/55' }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        @elseif ($featuredProjects->isNotEmpty())
                            @foreach ($featuredProjects as $index => $project)
                                <figure class="absolute inset-0 overflow-hidden transition-opacity duration-700 {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}" data-home-slide="{{ $index }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                    @if ($project->cover_image)
                                        <img src="{{ \\Illuminate\\Support\\Facades\\Storage::disk('public')->url($project->cover_image) }}" alt="{{ $project->getTranslation('title', $locale) }}" class="absolute inset-0 h-full w-full object-cover" @if ($index !== 0) loading="lazy" @endif>
                                    @else
                                        <div class="absolute inset-0 bg-gradient-to-br from-[#dbeafe] via-[#93c5fd] to-[#1e3a8a]">
                                            <svg viewBox="0 0 620 540" class="absolute inset-0 h-full w-full opacity-90" fill="none" aria-hidden="true">
                                                <circle cx="470" cy="105" r="58" fill="#fff" fill-opacity=".35"/>
                                                <path d="M0 430L620 370V540H0V430Z" fill="#dbeafe"/>
                                                <path d="M95 440V188L252 134V440H95Z" fill="#fff" stroke="#bfdbfe" stroke-width="5"/>
                                                <path d="M252 440V88L435 34V440H252Z" fill="#eff6ff" stroke="#bfdbfe" stroke-width="5"/>
                                                <path d="M435 440V220L545 181V440H435Z" fill="#fff" stroke="#bfdbfe" stroke-width="5"/>
                                                <path d="M124 221L224 187M124 268L224 234M124 315L224 281M124 362L224 328M124 409L224 375M286 124L401 90M286 171L401 137M286 218L401 184M286 265L401 231M286 312L401 278M286 359L401 325M286 406L401 372M458 255L520 233M458 302L520 280M458 349L520 327M458 396L520 374" stroke="#60a5fa" stroke-width="8" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                    @endif
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/10 to-transparent"></div>
                                    <figcaption class="absolute inset-x-0 bottom-0 z-10 p-6 text-white sm:p-7">
                                        <span class="inline-flex rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-[11px] font-extrabold text-white backdrop-blur">{{ $label('پروژه نمایشی', 'SHOWCASE PROJECT', 'مشروع تجريبي') }}</span>
                                        <h2 class="mt-3 text-2xl font-black sm:text-3xl">{{ $project->getTranslation('title', $locale) }}</h2>
                                        <p class="mt-2 text-sm leading-7 text-white/85">{{ $project->getTranslation('short_description', $locale, false) }}</p>
                                        <a href="{{ $project->getUrl($locale) }}" class="mt-3 inline-flex items-center gap-2 text-sm font-extrabold text-white underline decoration-white/60 underline-offset-4">{{ $label('مشاهده جزئیات پروژه', 'View project details', 'عرض تفاصيل المشروع') }}</a>
                                    </figcaption>
                                </figure>
                            @endforeach
                            @if ($featuredProjects->count() > 1)
                                <button type="button" data-home-slider-prev aria-label="{{ $label('اسلاید قبلی', 'Previous slide', 'الشريحة السابقة') }}" class="absolute start-4 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-800 shadow-lg transition hover:bg-white">‹</button>
                                <button type="button" data-home-slider-next aria-label="{{ $label('اسلاید بعدی', 'Next slide', 'الشريحة التالية') }}" class="absolute end-4 top-1/2 z-20 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-slate-800 shadow-lg transition hover:bg-white">›</button>
                                <div class="absolute inset-x-0 bottom-4 z-20 flex justify-center gap-2">
                                    @foreach ($featuredProjects as $index => $project)
                                        <button type="button" data-home-slider-dot="{{ $index }}" aria-label="{{ $label('نمایش اسلاید', 'Show slide', 'عرض الشريحة') }} {{ $index + 1 }}" class="h-2.5 rounded-full transition-all {{ $index === 0 ? 'w-7 bg-white' : 'w-2.5 bg-white/55' }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        @elseif ($heroCover)
                            <img src="{{ $heroCover }}" alt="{{ $heroProject->getTranslation('title', $locale) }}" class="absolute inset-0 h-full w-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/5 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 z-20 p-5 sm:p-7">
                                <span class="inline-flex rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-[11px] font-extrabold text-white backdrop-blur">{{ $label('ویترین پروژه‌های پردیس متر', 'PARDIS METER SHOWCASE', 'واجهة مشاريع پردیس متر') }}</span>
                                <h2 class="mt-3 text-2xl font-black text-white sm:text-3xl">{{ $heroProject->getTranslation('title', $locale) }}</h2>
                            </div>
                        @else
                            <div class="pardis-building-illustration absolute inset-0 flex items-end justify-center">
                                <svg viewBox="0 0 620 540" class="relative z-10 h-full w-full" fill="none" aria-hidden="true">
                                    <circle cx="470" cy="105" r="58" fill="#fff" fill-opacity=".26"/>
                                    <path d="M0 430L620 370V540H0V430Z" fill="#d8e6ff"/>
                                    <path d="M95 440V188L252 134V440H95Z" fill="#fff" stroke="#d4e1f7" stroke-width="5"/>
                                    <path d="M252 440V88L435 34V440H252Z" fill="#eaf1ff" stroke="#c7d8f6" stroke-width="5"/>
                                    <path d="M435 440V220L545 181V440H435Z" fill="#fff" stroke="#d4e1f7" stroke-width="5"/>
                                    <path d="M124 221L224 187M124 268L224 234M124 315L224 281M124 362L224 328M124 409L224 375" stroke="#8eb0eb" stroke-width="8" stroke-linecap="round"/>
                                    <path d="M286 124L401 90M286 171L401 137M286 218L401 184M286 265L401 231M286 312L401 278M286 359L401 325M286 406L401 372" stroke="#8eb0eb" stroke-width="8" stroke-linecap="round"/>
                                    <path d="M458 255L520 233M458 302L520 280M458 349L520 327M458 396L520 374" stroke="#8eb0eb" stroke-width="7" stroke-linecap="round"/>
                                    <path d="M0 440H620" stroke="#9bb6df" stroke-width="5"/>
                                </svg>
                            </div>
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/35 via-transparent to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 z-20 p-5 sm:p-7">
                                <span class="inline-flex rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-[11px] font-extrabold text-white backdrop-blur">{{ $label('ویترین پروژه‌های پردیس متر', 'PARDIS METER SHOWCASE', 'واجهة مشاريع پردیس متر') }}</span>
                                <h2 class="mt-3 text-2xl font-black text-white sm:text-3xl">{{ $label('پروژه‌های ملکی، شفاف و قابل بررسی', 'Property projects, clearly presented', 'مشاريع عقارية معروضة بوضوح') }}</h2>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="pointer-events-none absolute -bottom-5 -start-5 -z-10 h-36 w-36 rounded-[28px] border-2 border-brand-200"></div>
                <div class="pointer-events-none absolute -end-5 -top-5 -z-10 h-28 w-28 rounded-full bg-brand-100/70"></div>
            </div>
        </div>
    </section>

    <section class="relative z-10 -mt-1 bg-white py-7">
        <div class="container-site">
            <div class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-100 bg-white p-3 shadow-[0_14px_45px_rgba(15,23,42,.06)] sm:grid-cols-4 sm:p-5">
                @foreach ([
                    [$projectStats['projects'] ?? 0, $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة'), 'building'],
                    [$projectStats['units'] ?? 0, $label('واحد معرفی‌شده', 'Listed units', 'وحدات معروضة'), 'home'],
                    [$projectStats['under_construction'] ?? 0, $label('پروژه در حال ساخت', 'Under construction', 'مشاريع قيد الإنشاء'), 'tools'],
                    [$projectStats['completed'] ?? 0, $label('پروژه تکمیل‌شده', 'Completed projects', 'مشاريع مكتملة'), 'check'],
                ] as $index => $stat)
                    <div class="flex items-center gap-3 px-2 py-3 sm:px-4 {{ $index ? 'sm:border-s border-slate-100' : '' }}">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            @if ($stat[2] === 'building') <x-heroicon-o-building-office-2 class="h-5 w-5" />
                            @elseif ($stat[2] === 'home') <x-heroicon-o-home-modern class="h-5 w-5" />
                            @elseif ($stat[2] === 'tools') <x-heroicon-o-wrench-screwdriver class="h-5 w-5" />
                            @else <x-heroicon-o-check-circle class="h-5 w-5" /> @endif
                        </span>
                        <span><strong class="block text-2xl font-black leading-7 text-slate-950">{{ number_format($stat[0]) }}</strong><span class="mt-1 block text-[11px] font-bold leading-5 text-slate-500 sm:text-xs">{{ $stat[1] }}</span></span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="projects" class="bg-[#f7f9fc] py-16 sm:py-20">
        <div class="container-site">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('انتخاب پروژه‌ها', 'PROJECT COLLECTION', 'مجموعة المشاريع') }}</p>
                    <h2 class="mt-3 text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">{{ $label('پروژه‌های ملکی', 'Property projects', 'المشاريع العقارية') }}</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-8 text-slate-600 sm:text-base">{{ $label('مشخصات هر پروژه را بررسی کنید و برای آشنایی بیشتر، وارد صفحه اختصاصی آن شوید.', 'Review each project and open its dedicated page to learn more.', 'راجع تفاصيل كل مشروع وانتقل إلى صفحته الخاصة لمعرفة المزيد.') }}</p>
                </div>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-brand-200 bg-white px-5 py-3 text-sm font-extrabold text-brand-700 transition hover:border-brand-500 hover:bg-brand-50">
                    {{ $label('مشاهده همه پروژه‌ها', 'View all projects', 'عرض جميع المشاريع') }}
                    <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                </a>
            </div>
            @if ($featuredProjects->isNotEmpty())
                <div class="mt-9 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($featuredProjects as $project)
                        @include('partials.property-project-card', ['project' => $project, 'locale' => $locale])
                    @endforeach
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

    <section class="bg-white py-16 sm:py-20">
        <div class="container-site grid gap-10 lg:grid-cols-[.8fr_1.2fr] lg:items-center lg:gap-16">
            <div>
                <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('چرا پردیس متر؟', 'WHY PARDIS METER', 'لماذا پردیس متر؟') }}</p>
                <h2 class="mt-3 text-3xl font-black leading-[1.6] text-slate-950 sm:text-4xl">{{ $label('اطلاعات پروژه، منظم و در دسترس.', 'Project information, organized and accessible.', 'معلومات المشروع، منظمة ومتاحة.') }}</h2>
                <p class="mt-4 text-sm leading-8 text-slate-600">{{ $label('هدف این ویترین آن است که پیش از هر گفت‌وگو، تصویر روشن‌تری از پروژه، ساختمان و واحدهای معرفی‌شده داشته باشید.', 'This catalogue is designed to give you a clearer picture of each project, building and listed unit before you get in touch.', 'يهدف هذا الدليل إلى منحك صورة أوضح عن كل مشروع ومبنى ووحدة معروضة قبل التواصل معنا.') }}</p>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="mt-7 inline-flex items-center gap-2 text-sm font-extrabold text-brand-700">{{ $label('شروع بررسی پروژه‌ها', 'Start exploring', 'ابدأ الاستكشاف') }}<x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" /></a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    [$label('مشخصات فنی', 'Key specifications', 'المواصفات الأساسية'), $label('نوع کاربری، موقعیت، متراژ و وضعیت ساخت هر پروژه را یک‌جا ببینید.', 'See the property type, location, area and construction status in one place.', 'اطّلع على نوع العقار والموقع والمساحة وحالة البناء في مكان واحد.'), 'clipboard'],
                    [$label('تصاویر و گالری', 'Images and galleries', 'الصور والمعارض'), $label('تصاویر اصلی و گالری هر پروژه را در صفحه اختصاصی آن مرور کنید.', 'Browse cover images and project galleries on each dedicated page.', 'تصفح الصور الرئيسية ومعارض كل مشروع في صفحته الخاصة.'), 'photo'],
                    [$label('اطلاعات واحدها', 'Unit information', 'معلومات الوحدات'), $label('متراژ، طبقه، تعداد اتاق و امکانات واحدهای معرفی‌شده را بررسی کنید.', 'Review area, floor, bedrooms and features of listed units.', 'راجع المساحة والطابق والغرف ومزايا الوحدات المعروضة.'), 'home'],
                    [$label('پیگیری وضعیت ساخت', 'Construction status', 'حالة البناء'), $label('وضعیت ساخت و میزان پیشرفت ثبت‌شده پروژه را مشاهده کنید.', 'View the recorded construction status and progress of a project.', 'اطّلع على حالة البناء ونسبة التقدم المسجلة للمشروع.'), 'chart'],
                ] as $feature)
                    <article class="rounded-2xl border border-slate-100 bg-white p-6 shadow-[0_8px_28px_rgba(15,23,42,.045)] transition hover:-translate-y-1 hover:border-brand-200 hover:shadow-[0_18px_40px_rgba(29,78,216,.09)]">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            @if ($feature[2] === 'clipboard') <x-heroicon-o-clipboard-document-list class="h-6 w-6" />
                            @elseif ($feature[2] === 'photo') <x-heroicon-o-photo class="h-6 w-6" />
                            @elseif ($feature[2] === 'home') <x-heroicon-o-home-modern class="h-6 w-6" />
                            @else <x-heroicon-o-chart-bar class="h-6 w-6" /> @endif
                        </span>
                        <h3 class="mt-5 text-base font-black text-slate-900">{{ $feature[0] }}</h3>
                        <p class="mt-2 text-sm leading-7 text-slate-600">{{ $feature[1] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-[#f3f7ff] py-16 sm:py-20">
        <div class="container-site">
            <div class="mb-9 max-w-2xl">
                <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('مسیر آشنایی با پروژه', 'HOW TO EXPLORE', 'كيف تستكشف المشاريع') }}</p>
                <h2 class="mt-3 text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">{{ $label('از مشاهده تا دریافت اطلاعات، در سه قدم.', 'From browsing to more information in three steps.', 'من التصفح إلى طلب المعلومات في ثلاث خطوات.') }}</h2>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ([
                    [$label('انتخاب پروژه', 'Choose a project', 'اختر مشروعاً'), $label('از میان پروژه‌های معرفی‌شده، پروژه موردنظر را انتخاب کنید.', 'Choose a project from the published catalogue.', 'اختر مشروعاً من دليل المشاريع المنشورة.')],
                    [$label('بررسی جزئیات', 'Review the details', 'راجع التفاصيل'), $label('تصاویر، مشخصات ساختمان و اطلاعات واحدهای معرفی‌شده را ببینید.', 'Review images, building specifications and listed unit details.', 'راجع الصور ومواصفات المبنى وتفاصيل الوحدات المعروضة.')],
                    [$label('درخواست اطلاعات', 'Request information', 'اطلب المعلومات'), $label('برای پرسش یا دریافت توضیحات بیشتر با تیم پردیس متر ارتباط بگیرید.', 'Contact the Pardis Meter team with questions or requests.', 'تواصل مع فريق پردیس متر لطرح الأسئلة أو طلب التوضيحات.')],
                ] as $index => $step)
                    <article class="rounded-2xl border border-brand-100 bg-white p-7">
                        <span class="text-4xl font-black text-brand-100">0{{ $index + 1 }}</span>
                        <h3 class="mt-5 text-lg font-black text-slate-900">{{ $step[0] }}</h3>
                        <p class="mt-3 text-sm leading-8 text-slate-600">{{ $step[1] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-[#14213d] py-14 text-white sm:py-16">
        <div class="container-site flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-black tracking-[.16em] text-blue-200">{{ $label('در کنار شما هستیم', 'WE ARE HERE TO HELP', 'نحن هنا لمساعدتك') }}</p>
                <h2 class="mt-3 text-3xl font-black leading-relaxed text-white sm:text-4xl">{{ $label('درباره یک پروژه سؤال دارید؟', 'Have a question about a project?', 'هل لديك سؤال حول أحد المشاريع؟') }}</h2>
                <p class="mt-3 text-sm leading-8 text-slate-300">{{ $label('برای دریافت اطلاعات تکمیلی یا هماهنگی گفت‌وگو، با پردیس متر در ارتباط باشید.', 'Contact Pardis Meter to request further information or arrange a conversation.', 'تواصل مع پردیس متر لطلب معلومات إضافية أو تنسيق محادثة.') }}</p>
            </div>
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-500 px-7 py-4 text-sm font-extrabold text-white transition hover:bg-brand-400">
                {{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}
                <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
            </a>
        </div>
    </section>

    <div class="bg-white py-4">
        <div class="container-site text-center text-[11px] leading-6 text-slate-400">{{ $label('این وب‌سایت در حال حاضر برای معرفی و بررسی اطلاعات پروژه‌هاست و به‌تنهایی پیشنهاد سرمایه‌گذاری یا عرضه سهم محسوب نمی‌شود.', 'This website currently presents project information and does not constitute an investment or share offering.', 'يعرض هذا الموقع حالياً معلومات المشاريع فقط ولا يشكل عرضاً استثمارياً أو طرحاً للحصص.') }}</div>
    </div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-home-slider]').forEach((slider) => {
        const slides = Array.from(slider.querySelectorAll('[data-home-slide]'));
        if (slides.length < 2) return;
        const dots = Array.from(slider.querySelectorAll('[data-home-slider-dot]'));
        let active = 0;
        let timer;
        const show = (next) => {
            active = (next + slides.length) % slides.length;
            slides.forEach((slide, index) => {
                const visible = index === active;
                slide.classList.toggle('opacity-100', visible);
                slide.classList.toggle('opacity-0', !visible);
                slide.classList.toggle('pointer-events-none', !visible);
                slide.setAttribute('aria-hidden', visible ? 'false' : 'true');
            });
            dots.forEach((dot, index) => {
                dot.classList.toggle('w-7', index === active);
                dot.classList.toggle('w-2.5', index !== active);
                dot.classList.toggle('bg-white', index === active);
                dot.classList.toggle('bg-white/55', index !== active);
                dot.setAttribute('aria-current', index === active ? 'true' : 'false');
            });
        };
        const restart = () => {
            window.clearInterval(timer);
            timer = window.setInterval(() => show(active + 1), 5000);
        };
        slider.querySelector('[data-home-slider-prev]')?.addEventListener('click', () => { show(active - 1); restart(); });
        slider.querySelector('[data-home-slider-next]')?.addEventListener('click', () => { show(active + 1); restart(); });
        dots.forEach((dot) => dot.addEventListener('click', () => { show(Number(dot.dataset.homeSliderDot)); restart(); }));
        slider.addEventListener('mouseenter', () => window.clearInterval(timer));
        slider.addEventListener('mouseleave', restart);
        show(0);
        restart();
    });
});
</script>

@endsection
