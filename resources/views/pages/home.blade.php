@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp




@section('content')
    <section class="pardis-home-hero relative isolate overflow-hidden py-6 sm:py-10">
        <div class="pardis-home-hero__orb pardis-home-hero__orb--one" aria-hidden="true"></div>
        <div class="pardis-home-hero__orb pardis-home-hero__orb--two" aria-hidden="true"></div>

        <div class="container-site relative px-4 sm:px-6">
            <div class="homepage-image-slider relative min-h-[660px] overflow-hidden rounded-[26px] bg-slate-900 shadow-[0_30px_90px_rgba(15,35,75,.22)] sm:min-h-[590px] lg:min-h-[620px]"
                 data-home-slider
                 role="region"
                 aria-roledescription="carousel"
                 aria-label="{{ $label('اسلایدر تصاویر صفحه اصلی', 'Homepage image slider', 'عارض صور الصفحة الرئيسية') }}"
                 tabindex="0">
                @if ($sliderImages->isNotEmpty())
                    @foreach ($sliderImages as $index => $slide)
                        <figure class="absolute inset-0 transition-opacity duration-700 {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                                data-home-slide="{{ $index }}"
                                aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                            <img src="{{ $slide->getUrl() }}"
                                 alt="{{ $slide->altText($locale) }}"
                                 class="absolute inset-0 h-full w-full object-cover"
                                 @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                            <div class="absolute inset-0 bg-gradient-to-l from-slate-950/85 via-slate-950/55 to-slate-950/10"></div>
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/45 via-transparent to-slate-950/10"></div>

                            @if ($slide->getTranslation('title', $locale, false) || $slide->getTranslation('caption', $locale, false))
                                <figcaption class="absolute bottom-6 start-7 z-10 hidden max-w-xs text-start text-sm leading-7 text-white/90 md:block">
                                    @if ($slide->getTranslation('title', $locale, false))
                                        <span class="block font-extrabold">{{ $slide->getTranslation('title', $locale, false) }}</span>
                                    @endif
                                    @if ($slide->getTranslation('caption', $locale, false))
                                        <span class="mt-1 block text-xs text-white/75">{{ $slide->getTranslation('caption', $locale, false) }}</span>
                                    @endif
                                </figcaption>
                            @endif
                        </figure>
                    @endforeach
                @else
                    <div class="pardis-building-illustration absolute inset-0">
                        <svg viewBox="0 0 1200 700" class="absolute inset-0 h-full w-full" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="hero-sky" x2="0" y2="1">
                                    <stop stop-color="#b9d8fa"/>
                                    <stop offset="1" stop-color="#eaf3ff"/>
                                </linearGradient>
                                <linearGradient id="hero-building" x2="1" y2="1">
                                    <stop stop-color="#f8fbff"/>
                                    <stop offset="1" stop-color="#9bb9e0"/>
                                </linearGradient>
                            </defs>
                            <rect width="1200" height="700" fill="url(#hero-sky)"/>
                            <circle cx="980" cy="130" r="72" fill="#fff" fill-opacity=".6"/>
                            <path d="M0 560Q260 500 520 545T1200 510V700H0Z" fill="#9cc5b0"/>
                            <path d="M170 570V250L360 190V570H170Z" fill="url(#hero-building)" stroke="#fff" stroke-width="8"/>
                            <path d="M360 570V125L610 55V570H360Z" fill="#f7fbff" stroke="#fff" stroke-width="8"/>
                            <path d="M610 570V290L820 225V570H610Z" fill="url(#hero-building)" stroke="#fff" stroke-width="8"/>
                            <g stroke="#6b91bf" stroke-width="13" stroke-linecap="round">
                                <path d="M205 290L325 252M205 365L325 327M205 440L325 402M205 515L325 477"/>
                                <path d="M405 180L565 135M405 255L565 210M405 330L565 285M405 405L565 360M405 480L565 435"/>
                                <path d="M650 330L780 290M650 405L780 365M650 480L780 440"/>
                            </g>
                            <g fill="#34765d">
                                <circle cx="105" cy="580" r="56"/>
                                <circle cx="930" cy="555" r="74"/>
                                <circle cx="1060" cy="570" r="54"/>
                            </g>
                        </svg>
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-l from-slate-950/85 via-slate-950/55 to-slate-950/10"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/45 via-transparent to-slate-950/10"></div>
                @endif

                <div class="pointer-events-none absolute inset-0 z-10 flex items-center">
                    <div class="container-site w-full px-7 py-12 sm:px-12 lg:px-16">
                        <div class="max-w-2xl text-white">
                            <div class="inline-flex items-center gap-2 rounded-full border border-white/35 bg-white/15 px-4 py-2 text-xs font-extrabold text-white shadow-sm backdrop-blur-md">
                                <span class="h-2 w-2 rounded-full bg-blue-300"></span>
                                {{ $label('پلتفرم معرفی و بررسی پروژه‌های ملکی', 'PROPERTY PROJECTS PLATFORM', 'منصة استكشاف المشاريع العقارية') }}
                            </div>
                            <h1 class="mt-6 max-w-2xl text-3xl font-black leading-[1.65] tracking-tight text-white sm:text-4xl lg:text-5xl">
                                {{ $label('خانه‌ای برای شناخت بهتر فرصت‌های ملکی', 'A clearer way to explore property projects', 'طريقة أوضح لاستكشاف المشاريع العقارية') }}
                            </h1>
                            <p class="mt-5 max-w-xl text-sm leading-8 text-white/90 sm:text-base sm:leading-9">
                                {{ $label('در پردیس متر، پروژه‌های ملکی و اطلاعات هر ساختمان را یک‌جا ببینید؛ از موقعیت و مشخصات فنی تا تصاویر، امکانات و واحدهای معرفی‌شده.', 'Explore property projects in one place, from location and specifications to imagery, amenities and listed units.', 'استكشف المشاريع العقارية في مكان واحد، من الموقع والمواصفات إلى الصور والمرافق والوحدات المعروضة.') }}
                            </p>
                            <div class="pointer-events-auto mt-7 flex flex-wrap gap-3">
                                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-brand-950/20 transition hover:-translate-y-0.5 hover:bg-brand-700">
                                    {{ $label('مشاهده پروژه‌ها', 'Explore projects', 'استكشف المشاريع') }}
                                    <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                                </a>
                                <a href="{{ route('contact', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg border border-white/65 bg-white/10 px-6 py-3.5 text-sm font-extrabold text-white backdrop-blur transition hover:bg-white hover:text-slate-900">
                                    {{ $label('درخواست اطلاعات', 'Request information', 'طلب المعلومات') }}
                                </a>
                            </div>
                            <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3 text-xs font-semibold text-white/85">
                                <span class="inline-flex items-center gap-2"><x-heroicon-o-check-badge class="h-4 w-4 text-blue-200" />{{ $label('مشخصات پروژه در یک نگاه', 'Project details at a glance', 'تفاصيل المشروع بنظرة واحدة') }}</span>
                                <span class="inline-flex items-center gap-2"><x-heroicon-o-photo class="h-4 w-4 text-blue-200" />{{ $label('تصاویر و اطلاعات واحدها', 'Images and unit information', 'الصور ومعلومات الوحدات') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($sliderImages->count() > 1)
                    <button type="button"
                            data-home-slider-prev
                            aria-label="{{ $label('عکس قبلی', 'Previous image', 'الصورة السابقة') }}"
                            class="absolute start-5 top-1/2 z-30 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/40 bg-slate-950/35 text-2xl text-white shadow-lg backdrop-blur transition hover:bg-slate-950/70 sm:start-7">
                        {{ $isFa || $isAr ? '›' : '‹' }}
                    </button>
                    <button type="button"
                            data-home-slider-next
                            aria-label="{{ $label('عکس بعدی', 'Next image', 'الصورة التالية') }}"
                            class="absolute end-5 top-1/2 z-30 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/40 bg-slate-950/35 text-2xl text-white shadow-lg backdrop-blur transition hover:bg-slate-950/70 sm:end-7">
                        {{ $isFa || $isAr ? '‹' : '›' }}
                    </button>
                    <div class="absolute inset-x-0 bottom-5 z-30 flex justify-center gap-2" data-home-slider-dots>
                        @foreach ($sliderImages as $index => $slide)
                            <button type="button"
                                    data-home-slider-dot="{{ $index }}"
                                    aria-label="{{ $label('نمایش عکس', 'Show image', 'عرض الصورة') }} {{ $index + 1 }}"
                                    class="h-2.5 rounded-full transition-all {{ $index === 0 ? 'w-8 bg-white' : 'w-2.5 bg-white/55' }}">
                            </button>
                        @endforeach
                    </div>
                @elseif ($sliderImages->isNotEmpty())
                    <div class="absolute bottom-5 inset-x-0 z-30 flex justify-center">
                        <span class="rounded-full bg-slate-950/35 px-3 py-1 text-[11px] font-bold text-white backdrop-blur">{{ $label('۱ تصویر فعال', '1 active image', 'صورة واحدة نشطة') }}</span>
                    </div>
                @else
                    <div class="absolute bottom-5 inset-x-0 z-30 flex justify-center px-4">
                        <span class="rounded-full border border-white/25 bg-slate-950/45 px-4 py-2 text-center text-xs font-semibold text-white backdrop-blur">
                            {{ $label('هنوز تصویری برای اسلایدر ثبت نشده است؛ تصاویر فعال گالری در این بخش نمایش داده می‌شوند.', 'No slider images have been added yet. Active gallery images will appear here.', 'لم تتم إضافة صور للعارض بعد؛ ستظهر صور المعرض النشطة هنا.') }}
                        </span>
                    </div>
                @endif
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
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex w-fit shrink-0 self-start items-center gap-2 rounded-lg border border-brand-200 bg-white px-4 py-2.5 text-sm font-extrabold text-brand-700 transition hover:border-brand-500 hover:bg-brand-50 sm:self-auto">
                    {{ $label('مشاهده همه پروژه‌ها', 'View all projects', 'عرض جميع المشاريع') }}
                    <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                </a>
            </div>
            @if ($featuredProjects->isNotEmpty())
                <div class="mt-9 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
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


@endsection
