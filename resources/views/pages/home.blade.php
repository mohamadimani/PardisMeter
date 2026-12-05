@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp




@section('content')
    <section class="relative z-10 bg-white py-6 sm:py-8">
        <div class="container-site">
            <div class="grid items-stretch gap-3 rounded-2xl border border-slate-100 bg-white p-3 shadow-[0_14px_45px_rgba(15,23,42,.06)] sm:gap-4 sm:p-4 lg:grid-cols-[1.05fr_.95fr]">
                <div class="homepage-image-slider group relative min-h-[180px] overflow-hidden rounded-xl bg-slate-100 sm:min-h-[205px] lg:min-h-[220px]"
                     @if ($sliderImages->isNotEmpty())
                         data-home-slider
                         role="region"
                         aria-roledescription="carousel"
                         aria-label="{{ $label('اسلایدر تصاویر صفحه اصلی', 'Homepage image slider', 'عارض صور الصفحة الرئيسية') }}"
                         tabindex="0"
                     @endif>
                    @if ($sliderImages->isNotEmpty())
                        @foreach ($sliderImages as $index => $slide)
                            <figure class="absolute inset-0 transition-opacity duration-700 {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                                    data-home-slide="{{ $index }}"
                                    aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                <img src="{{ $slide->getUrl() }}"
                                     alt="{{ $slide->altText($locale) }}"
                                     class="absolute inset-0 h-full w-full object-cover"
                                     @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/45 via-transparent to-slate-950/5"></div>

                                @if ($slide->getTranslation('title', $locale, false) || $slide->getTranslation('caption', $locale, false))
                                    <figcaption class="absolute inset-x-4 bottom-4 z-10 text-start text-sm leading-6 text-white drop-shadow sm:inset-x-5 sm:bottom-5">
                                        @if ($slide->getTranslation('title', $locale, false))
                                            <span class="block font-extrabold">{{ $slide->getTranslation('title', $locale, false) }}</span>
                                        @endif
                                        @if ($slide->getTranslation('caption', $locale, false))
                                            <span class="mt-1 block text-xs text-white/90">{{ $slide->getTranslation('caption', $locale, false) }}</span>
                                        @endif
                                    </figcaption>
                                @endif
                            </figure>
                        @endforeach

                        @if ($sliderImages->count() > 1)
                            <button type="button"
                                    data-home-slider-prev
                                    aria-label="{{ $label('عکس قبلی', 'Previous image', 'الصورة السابقة') }}"
                                    class="absolute start-3 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-white/85 text-xl text-slate-800 shadow-sm backdrop-blur transition hover:bg-white">
                                {{ $isFa || $isAr ? '›' : '‹' }}
                            </button>
                            <button type="button"
                                    data-home-slider-next
                                    aria-label="{{ $label('عکس بعدی', 'Next image', 'الصورة التالية') }}"
                                    class="absolute end-3 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/60 bg-white/85 text-xl text-slate-800 shadow-sm backdrop-blur transition hover:bg-white">
                                {{ $isFa || $isAr ? '‹' : '›' }}
                            </button>
                            <div class="absolute inset-x-0 bottom-3 z-20 flex justify-center gap-1.5" data-home-slider-dots>
                                @foreach ($sliderImages as $index => $slide)
                                    <button type="button"
                                            data-home-slider-dot="{{ $index }}"
                                            aria-label="{{ $label('نمایش عکس', 'Show image', 'عرض الصورة') }} {{ $index + 1 }}"
                                            class="h-2 rounded-full transition-all {{ $index === 0 ? 'w-7 bg-white' : 'w-2 bg-white/60' }}">
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <span class="absolute bottom-3 end-3 z-20 rounded-full bg-slate-950/45 px-2.5 py-1 text-[10px] font-bold text-white backdrop-blur">
                                {{ $label('تصویر منتخب', 'Featured image', 'صورة مميزة') }}
                            </span>
                        @endif
                    @else
                        <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-gradient-to-br from-slate-50 to-blue-50 px-5 text-center text-slate-500">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-brand-600 shadow-sm">
                                <x-heroicon-o-photo class="h-6 w-6" />
                            </span>
                            <span class="text-xs font-bold">{{ $label('تصاویر اسلایدر هنوز ثبت نشده‌اند', 'No slider images have been added yet', 'لم تتم إضافة صور للعارض بعد') }}</span>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 sm:gap-3">
                    @foreach ([
                        [$projectStats['projects'] ?? 0, $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة'), 'building'],
                        [$projectStats['units'] ?? 0, $label('واحد معرفی‌شده', 'Listed units', 'وحدات معروضة'), 'home'],
                        [$projectStats['under_construction'] ?? 0, $label('پروژه در حال ساخت', 'Under construction', 'مشاريع قيد الإنشاء'), 'tools'],
                        [$projectStats['completed'] ?? 0, $label('پروژه تکمیل‌شده', 'Completed projects', 'مشاريع مكتملة'), 'check'],
                    ] as $index => $stat)
                        <div class="flex min-h-[82px] items-center gap-2.5 rounded-xl bg-slate-50/80 px-3 py-3 sm:min-h-[96px] sm:gap-3 sm:px-4">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 sm:h-11 sm:w-11">
                                @if ($stat[2] === 'building') <x-heroicon-o-building-office-2 class="h-5 w-5" />
                                @elseif ($stat[2] === 'home') <x-heroicon-o-home-modern class="h-5 w-5" />
                                @elseif ($stat[2] === 'tools') <x-heroicon-o-wrench-screwdriver class="h-5 w-5" />
                                @else <x-heroicon-o-check-circle class="h-5 w-5" /> @endif
                            </span>
                            <span class="min-w-0">
                                <strong class="block text-xl font-black leading-7 text-slate-950 sm:text-2xl">{{ number_format($stat[0]) }}</strong>
                                <span class="mt-1 block text-[10px] font-bold leading-5 text-slate-500 sm:text-xs">{{ $stat[1] }}</span>
                            </span>
                        </div>
                    @endforeach
                </div>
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
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex h-10 min-h-0 w-fit shrink-0 self-start items-center justify-center gap-2 rounded-xl border border-brand-200 bg-white px-4 py-0 text-xs font-bold leading-none text-brand-700 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-brand-400 hover:bg-brand-50 hover:shadow-md sm:self-end">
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
