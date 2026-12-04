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
    <section class="property-home-hero relative isolate overflow-hidden bg-slate-950 text-white">
        <div class="property-home-hero__grid pointer-events-none absolute inset-0 opacity-30" aria-hidden="true"></div>
        <div class="container-site relative grid items-center gap-12 py-16 sm:py-20 lg:min-h-[650px] lg:grid-cols-[1.02fr_.98fr] lg:gap-16 lg:py-24">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 border border-teal-300/30 bg-teal-300/10 px-4 py-2 text-xs font-bold tracking-wide text-teal-100">
                    <span class="h-2 w-2 rounded-full bg-teal-300"></span>
                    {{ $label('معرفی و بررسی پروژه‌های ملکی', 'PROPERTY PROJECTS & INSIGHTS', 'عرض واستكشاف المشاريع العقارية') }}
                </div>

                <h1 class="mt-7 text-4xl font-black leading-[1.55] text-white sm:text-5xl lg:text-[3.55rem]">
                    {{ $label('پروژه‌های ملکی را دقیق‌تر بشناسید.', 'Get to know property projects in greater detail.', 'تعرّف على المشاريع العقارية بمزيد من الوضوح.') }}
                </h1>

                <p class="mt-6 max-w-xl text-base leading-8 text-slate-300 sm:text-lg sm:leading-9">
                    {{ $label(
                        'در پردیس متر، اطلاعات ساختمان‌ها و واحدهای معرفی‌شده در فضایی روشن و منظم کنار هم قرار می‌گیرند تا بتوانید پیش از هر تصمیم، جزئیات هر پروژه را بهتر بررسی کنید.',
                        'Pardis Meter brings building and unit information together in a clear, structured space, helping you review the details of each project before making a decision.',
                        'يجمع پردیس متر معلومات المباني والوحدات المعروضة في مساحة واضحة ومنظمة، لتتمكن من مراجعة تفاصيل كل مشروع قبل اتخاذ أي قرار.'
                    ) }}
                </p>

                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}"
                       class="inline-flex items-center gap-2 bg-teal-500 px-6 py-3.5 text-sm font-extrabold text-white transition hover:bg-teal-400">
                        {{ $label('مشاهده پروژه‌ها', 'Explore projects', 'استكشف المشاريع') }}
                        <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                    </a>
                    <a href="{{ route('contact', ['locale' => $locale]) }}"
                       class="inline-flex items-center border border-white/25 px-6 py-3.5 text-sm font-bold text-white transition hover:border-white hover:bg-white/10">
                        {{ $label('درخواست اطلاعات', 'Request information', 'طلب المعلومات') }}
                    </a>
                </div>

                <p class="mt-8 max-w-xl text-xs leading-6 text-slate-400">
                    {{ $label(
                        'اطلاعات این وب‌سایت با هدف معرفی و بررسی پروژه‌ها ارائه می‌شود و به‌تنهایی به معنی پیشنهاد سرمایه‌گذاری یا عرضه سهم نیست.',
                        'This website presents property information for review and does not, by itself, constitute an investment or share offering.',
                        'تُعرض المعلومات هنا للتعريف بالمشاريع ومراجعتها، ولا تشكل بحد ذاتها عرضاً استثمارياً أو طرحاً للحصص.'
                    ) }}
                </p>
            </div>

            <div class="relative mx-auto w-full max-w-[560px]">
                <div class="property-home-hero__frame relative overflow-hidden">
                    @if ($heroCover)
                        <img src="{{ $heroCover }}" alt="{{ $heroProject->getTranslation('title', $locale) }}" class="absolute inset-0 h-full w-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/10 to-slate-950/10"></div>
                    @else
                        <div class="property-image-placeholder property-image-placeholder--hero absolute inset-0 flex items-center justify-center">
                            <div class="relative z-10 w-[72%] max-w-[340px]">
                                <svg viewBox="0 0 360 420" class="w-full drop-shadow-2xl" fill="none" aria-hidden="true">
                                    <path d="M25 390V178L112 125V390M112 390V64L250 22V390M250 390V150L335 111V390" stroke="white" stroke-opacity=".78" stroke-width="3"/>
                                    <path d="M42 205H95M42 245H95M42 285H95M42 325H95M132 100H230M132 145H230M132 190H230M132 235H230M132 280H230M132 325H230M269 178H316M269 220H316M269 262H316M269 304H316" stroke="white" stroke-opacity=".7" stroke-width="3"/>
                                    <path d="M154 390V348C154 327 171 310 192 310C213 310 230 327 230 348V390" stroke="white" stroke-opacity=".9" stroke-width="3"/>
                                    <path d="M14 390H346" stroke="white" stroke-opacity=".65" stroke-width="3"/>
                                </svg>
                            </div>
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/65 via-transparent to-slate-950/5"></div>
                        </div>
                    @endif

                    <div class="absolute inset-x-0 bottom-0 z-20 p-6 sm:p-8">
                        <p class="text-xs font-bold tracking-[.18em] text-teal-200">{{ $label('کاتالوگ املاک پردیس متر', 'PARDIS METER PROPERTY CATALOGUE', 'دليل عقارات پردیس متر') }}</p>
                        <h2 class="mt-3 text-2xl font-black leading-9 text-white sm:text-3xl">
                            {{ $heroProject ? $heroProject->getTranslation('title', $locale) : $label('نگاهی روشن به هر پروژه', 'A clearer view of every project', 'رؤية أوضح لكل مشروع') }}
                        </h2>
                        @if ($heroProject && ($heroProject->city || $heroProject->neighborhood))
                            <p class="mt-2 flex items-center gap-2 text-sm text-white/80">
                                <x-heroicon-o-map-pin class="h-4 w-4" />
                                {{ collect([$heroProject->neighborhood, $heroProject->city])->filter()->implode('، ') }}
                            </p>
                        @else
                            <p class="mt-2 text-sm text-white/75">{{ $label('مشخصات، تصاویر و اطلاعات واحدها در یک صفحه', 'Details, images and unit information in one place', 'المواصفات والصور ومعلومات الوحدات في صفحة واحدة') }}</p>
                        @endif
                    </div>
                    <div class="absolute end-5 top-5 z-20 border border-white/30 bg-slate-950/35 px-4 py-2 text-xs font-bold text-white backdrop-blur">
                        {{ $label('پلتفرم معرفی پروژه', 'PROJECT SHOWCASE', 'منصة عرض المشاريع') }}
                    </div>
                </div>
                <div class="pointer-events-none absolute -bottom-5 -start-5 -z-10 h-40 w-40 border border-teal-300/30"></div>
                <div class="pointer-events-none absolute -end-4 -top-4 -z-10 h-28 w-28 border border-white/15"></div>
            </div>
        </div>
    </section>

    <section id="projects" class="bg-[#f5f7f5] py-16 sm:py-20">
        <div class="container-site">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-extrabold tracking-[.16em] text-teal-800">{{ $label('انتخاب پروژه‌ها', 'PROJECT COLLECTION', 'مجموعة المشاريع') }}</p>
                    <h2 class="mt-3 text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">
                        {{ $label('پروژه‌های ملکی', 'Property projects', 'المشاريع العقارية') }}
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base">
                        {{ $label('با جزئیات هر ساختمان آشنا شوید و واحدهای معرفی‌شده را در صفحه اختصاصی همان پروژه ببینید.', 'Explore each building and review the units presented on its dedicated project page.', 'اطّلع على تفاصيل كل مبنى والوحدات المعروضة في صفحته الخاصة.') }}
                    </p>
                </div>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex shrink-0 items-center gap-2 text-sm font-extrabold text-teal-800 hover:text-teal-600">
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
                <div class="mt-9 grid gap-6 border border-dashed border-slate-300 bg-white p-8 sm:grid-cols-[auto_1fr] sm:items-center sm:p-10">
                    <div class="flex h-16 w-16 items-center justify-center bg-teal-50 text-teal-800">
                        <x-heroicon-o-building-office-2 class="h-8 w-8" />
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-slate-900">{{ $label('پروژه‌ها در حال آماده‌سازی هستند', 'Projects are being prepared', 'المشاريع قيد الإعداد') }}</h3>
                        <p class="mt-2 text-sm leading-7 text-slate-600">{{ $label('به‌محض تکمیل و تأیید اطلاعات، پروژه‌ها در همین بخش نمایش داده می‌شوند. برای دریافت اطلاعات بیشتر با ما در ارتباط باشید.', 'Projects will appear here as soon as their information is complete and approved. Contact us for further information.', 'ستظهر المشاريع هنا فور استكمال معلوماتها واعتمادها. تواصل معنا لمزيد من المعلومات.') }}</p>
                        <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-4 inline-flex text-sm font-extrabold text-teal-800 hover:underline">{{ $label('ارتباط با پردیس متر', 'Contact Pardis Meter', 'تواصل مع پردیس متر') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section class="bg-white py-16 sm:py-20">
        <div class="container-site">
            <div class="max-w-2xl">
                <p class="text-xs font-extrabold tracking-[.16em] text-teal-800">{{ $label('تجربه‌ای روشن و منظم', 'A CLEARER EXPERIENCE', 'تجربة واضحة ومنظمة') }}</p>
                <h2 class="mt-3 text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">{{ $label('برای بررسی هر پروژه، اطلاعات مهم باید در دسترس باشد.', 'The right information should be easy to find.', 'يجب أن تكون المعلومات المهمة متاحة عند مراجعة كل مشروع.') }}</h2>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ([
                    [$label('شناخت مشخصات پروژه', 'Project overview', 'نظرة عامة على المشروع'), $label('نوع کاربری، موقعیت، متراژ، تعداد طبقات و وضعیت ساخت را یک‌جا ببینید.', 'Review property type, location, area, floors and construction status in one place.', 'راجع نوع العقار والموقع والمساحة والطوابق وحالة البناء في مكان واحد.'), 'heroicon-o-building-office-2'],
                    [$label('بررسی واحدها', 'Unit details', 'تفاصيل الوحدات'), $label('اطلاعات واحدهای معرفی‌شده، متراژ و امکانات هرکدام را مقایسه کنید.', 'Review the area and features of the units selected for display.', 'راجع مساحة ومزايا الوحدات المختارة للعرض.'), 'heroicon-o-home-modern'],
                    [$label('ارتباط و دریافت اطلاعات', 'Ask for more information', 'طلب مزيد من المعلومات'), $label('برای پرسش درباره یک پروژه یا دریافت توضیحات تکمیلی، مسیر ارتباطی مشخصی در اختیار دارید.', 'Use a clear contact channel to ask questions or request further details.', 'استخدم قناة تواصل واضحة لطرح الأسئلة أو طلب مزيد من التفاصيل.'), 'heroicon-o-chat-bubble-left-right'],
                ] as $feature)
                    <article class="border border-slate-200 bg-white p-7 transition hover:-translate-y-1 hover:border-teal-300 hover:shadow-lg hover:shadow-slate-900/5">
                        <div class="flex h-12 w-12 items-center justify-center bg-teal-50 text-teal-800">
                            @if ($feature[2] === 'heroicon-o-building-office-2')
                                <x-heroicon-o-building-office-2 class="h-6 w-6" />
                            @elseif ($feature[2] === 'heroicon-o-home-modern')
                                <x-heroicon-o-home-modern class="h-6 w-6" />
                            @else
                                <x-heroicon-o-chat-bubble-left-right class="h-6 w-6" />
                            @endif
                        </div>
                        <h3 class="mt-5 text-lg font-black text-slate-900">{{ $feature[0] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">{{ $feature[1] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-[#eef3f0] py-16 sm:py-20">
        <div class="container-site grid gap-10 lg:grid-cols-[.8fr_1.2fr] lg:items-center">
            <div>
                <p class="text-xs font-extrabold tracking-[.16em] text-teal-800">{{ $label('مسیر بررسی پروژه', 'HOW TO EXPLORE', 'خطوات استكشاف المشروع') }}</p>
                <h2 class="mt-3 text-3xl font-black leading-relaxed text-slate-950">{{ $label('از مشاهده تا گفت‌وگو، ساده و مشخص.', 'From browsing to conversation, clearly.', 'من الاستكشاف إلى التواصل، بخطوات واضحة.') }}</h2>
                <p class="mt-4 text-sm leading-7 text-slate-600">{{ $label('پردیس متر کمک می‌کند پیش از تماس، تصویر منظم‌تری از پروژه و واحدهای آن داشته باشید.', 'Pardis Meter helps you build a clearer picture of a project and its units before getting in touch.', 'يساعدك پردیس متر على تكوين صورة أوضح عن المشروع ووحداته قبل التواصل.') }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    ['01', $label('انتخاب پروژه', 'Choose a project', 'اختر مشروعاً'), $label('از میان پروژه‌های معرفی‌شده، مورد موردنظر را باز کنید.', 'Open a project from the catalogue.', 'افتح مشروعاً من الدليل.')],
                    ['02', $label('بررسی جزئیات', 'Review the details', 'راجع التفاصيل'), $label('مشخصات ساختمان و واحدهای قابل نمایش را بررسی کنید.', 'Review the building and listed unit details.', 'راجع تفاصيل المبنى والوحدات المعروضة.')],
                    ['03', $label('درخواست اطلاعات', 'Get in touch', 'تواصل معنا'), $label('برای پرسش یا توضیحات بیشتر با تیم پردیس متر ارتباط بگیرید.', 'Contact the Pardis Meter team with questions.', 'تواصل مع فريق پردیس متر لطرح أسئلتك.')],
                ] as $step)
                    <div class="border border-slate-200 bg-white p-6">
                        <span class="text-3xl font-black text-teal-700">{{ $step[0] }}</span>
                        <h3 class="mt-5 font-black text-slate-900">{{ $step[1] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">{{ $step[2] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-slate-950 py-16 text-white sm:py-20">
        <div class="container-site flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-extrabold tracking-[.16em] text-teal-300">{{ $label('در کنار شما هستیم', 'LET’S TALK', 'نحن هنا لمساعدتك') }}</p>
                <h2 class="mt-3 text-3xl font-black leading-relaxed text-white sm:text-4xl">{{ $label('درباره پروژه‌ای سؤال دارید؟', 'Have a question about a project?', 'هل لديك سؤال حول أحد المشاريع؟') }}</h2>
                <p class="mt-3 text-sm leading-7 text-slate-300">{{ $label('برای دریافت اطلاعات تکمیلی یا هماهنگی گفت‌وگو، با پردیس متر در ارتباط باشید.', 'Contact Pardis Meter to request further information or arrange a conversation.', 'تواصل مع پردیس متر لطلب معلومات إضافية أو تنسيق محادثة.') }}</p>
            </div>
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="inline-flex shrink-0 items-center justify-center gap-2 bg-teal-500 px-7 py-4 text-sm font-extrabold text-white transition hover:bg-teal-400">
                {{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}
                <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
            </a>
        </div>
    </section>
@endsection
