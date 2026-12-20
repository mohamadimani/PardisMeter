@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $rtl = $isFa || $isAr;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $arrow = 'h-4 w-4 ' . ($rtl ? '' : 'rotate-180');
    $siteName = \App\Support\SiteSettings::get('site_name', 'پردیس متر');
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
    @php
        $hasMultipleHomepageSlides = $homepageSlides->count() > 1;
    @endphp
    {{-- Hero: full-width slider, text over the image (design mockup) --}}
    <section class="pm-hero relative isolate bg-[#07142f]">
        <div class="homepage-image-slider group relative h-[310px] overflow-hidden bg-[#07142f] sm:h-[350px] lg:h-[410px]"
             @if ($hasMultipleHomepageSlides) data-home-slider @endif
             role="region"
             @if ($hasMultipleHomepageSlides) aria-roledescription="carousel" @endif
             aria-label="{{ $label('اسلایدر پروژه‌های پردیس متر', 'Pardis Meter project slider', 'عارض مشاريع پردیس متر') }}"
             tabindex="0">
            @foreach ($homepageSlides as $index => $slide)
                @php
                    $isFirstSlide = $index === 0;
                    $headline = $isFirstSlide
                        ? $label('سامانه جامع سرمایه‌گذاری و فروش متری پروژه‌های مسکونی و تجاری', 'A complete platform for metre-based property investment and sales', 'منصة متكاملة للاستثمار والبيع بالمتر في المشاريع السكنية والتجارية')
                        : (filled($slide['title']) ? $slide['title'] : $label('پروژه‌های ملکی را شفاف‌تر بشناسید', 'Discover property projects with clarity', 'اكتشف المشاريع العقارية بوضوح'));
                    $subline = $isFirstSlide
                        ? $label('سرمایه‌گذاری هوشمند، آینده‌ای مطمئن', 'Smart investing, a confident future', 'استثمار ذكي لمستقبل مطمئن')
                        : (filled($slide['caption']) ? $slide['caption'] : '');
                    $headTag = $isFirstSlide ? 'h1' : 'p';
                @endphp
                <figure class="absolute inset-0 {{ $hasMultipleHomepageSlides ? 'transition-opacity duration-700 ease-in-out' : '' }} {{ $isFirstSlide ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                        data-home-slide="{{ $index }}"
                        aria-hidden="{{ $isFirstSlide ? 'false' : 'true' }}">
                    <img src="{{ $slide['url'] }}"
                         alt="{{ $slide['alt'] ?: $label('پروژه‌های ملکی پردیس متر', 'Pardis Meter property projects', 'مشاريع پردیس متر العقارية') }}"
                         class="absolute inset-0 h-full w-full object-cover object-center"
                         onerror="this.onerror=null;this.src='{{ asset('images/homepage-slider-fallback.svg') }}';"
                         @if ($isFirstSlide) fetchpriority="high" @else loading="lazy" @endif>
                    <div class="absolute inset-0 bg-gradient-to-l from-[#07142f]/70 via-[#07142f]/40 to-[#07142f]/3"></div>

                    <figcaption class="absolute inset-0 z-10 flex items-center pb-16">
                        <div class="container-site">
                            <div class="max-w-xl px-5 text-start sm:px-2 lg:max-w-2xl">
                                <p class="font-display text-4xl font-black leading-tight text-[#f5b83d] drop-shadow sm:text-5xl lg:text-6xl">{{ $siteName }}</p>
                                <{{ $headTag }} class="mt-4 text-xl font-black leading-[1.9] text-white drop-shadow sm:text-2xl lg:text-[1.7rem]">{{ $headline }}</{{ $headTag }}>
                                @if (filled($subline))
                                    <p class="mt-3 text-sm font-bold leading-8 text-[#f5c451] sm:text-lg">{{ $subline }}</p>
                                @endif
                                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="pm-hero-btn mt-6">
                                    {{ $label('شروع سرمایه‌گذاری', 'Start investing', 'ابدأ الاستثمار') }}
                                </a>
                            </div>
                        </div>
                    </figcaption>
                </figure>
            @endforeach

            @if (($liveVisitors ?? 0) > 0)
                <div class="absolute end-5 top-5 z-20 hidden items-center gap-2 rounded-full border border-[#f5b83d]/35 bg-[#07142f]/80 px-3.5 py-2 text-[11px] font-bold text-white backdrop-blur sm:inline-flex">
                    <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#f5b83d] opacity-60"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-[#f5b83d]"></span></span>
                    <strong class="text-[#f5c451]">{{ number_format($liveVisitors) }}</strong>
                    <span>{{ $label('بازدیدکننده در ۵ دقیقه اخیر', 'visitors in the last 5 minutes', 'زائرون خلال آخر ٥ دقائق') }}</span>
                </div>
            @endif

            @if ($hasMultipleHomepageSlides)
                <button type="button" data-home-slider-prev aria-label="{{ $label('اسلاید قبلی', 'Previous slide', 'الشريحة السابقة') }}" class="pm-hero-arrow start-3 hidden sm:flex sm:start-5">{{ $rtl ? '›' : '‹' }}</button>
                <button type="button" data-home-slider-next aria-label="{{ $label('اسلاید بعدی', 'Next slide', 'الشريحة التالية') }}" class="pm-hero-arrow end-3 hidden sm:flex sm:end-5">{{ $rtl ? '‹' : '›' }}</button>

                <div class="absolute inset-x-0 bottom-14 z-20 flex justify-center gap-2" data-home-slider-dots>
                    @foreach ($homepageSlides as $index => $slide)
                        <button type="button" data-home-slider-dot="{{ $index }}"
                                aria-label="{{ $label('نمایش اسلاید', 'Show slide', 'عرض الشريحة') }} {{ $index + 1 }}"
                                aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                class="h-2.5 rounded-full transition-all {{ $index === 0 ? 'w-7 bg-[#f5b83d]' : 'w-2.5 bg-white/60' }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Feature strip: only things the site actually does --}}
    <section class="bg-white pb-0 pt-6 sm:pb-0 sm:pt-8">
        <div class="container-site">
            <div class="pm-features grid grid-cols-2 gap-y-6 px-3 py-6 text-center sm:px-6 md:grid-cols-3 lg:grid-cols-5">
                @foreach ([
                    ['shield', $label('اطلاعات شفاف', 'Clear project information', 'معلومات واضحة'), $label('مشخصات هر پروژه', 'for every project', 'لكل مشروع')],
                    ['bolt', $label('محاسبه آنی', 'Instant calculation', 'حساب فوري'), $label('متراژ و مبلغ', 'of area and amount', 'للمساحة والمبلغ')],
                    ['chat', $label('پشتیبانی و پاسخگویی', 'Support and replies', 'دعم وردود'), $label('گفت‌وگو با تیم', 'talk to the team', 'تحدث مع الفريق')],
                    ['chart', $label('پیگیری در پنل', 'Track in your panel', 'متابعة في لوحتك'), $label('وضعیت و پیشرفت ساخت', 'status and build progress', 'الحالة وتقدم البناء')],
                    ['clipboard', $label('ثبت درخواست', 'Submit a request', 'تسجيل طلب'), $label('با کد پیگیری', 'with a reference code', 'برمز متابعة')],
                ] as $feature)
                    <div class="flex flex-col items-center gap-3 px-2 lg:border-e lg:border-[#cfdcf2] lg:last:border-e-0">
                        <span class="pm-features__icon">
                            @if ($feature[0] === 'shield') <x-heroicon-o-shield-check class="h-6 w-6" />
                            @elseif ($feature[0] === 'bolt') <x-heroicon-o-bolt class="h-6 w-6" />
                            @elseif ($feature[0] === 'chat') <x-heroicon-o-chat-bubble-left-right class="h-6 w-6" />
                            @elseif ($feature[0] === 'chart') <x-heroicon-o-chart-bar class="h-6 w-6" />
                            @else <x-heroicon-o-clipboard-document-check class="h-6 w-6" /> @endif
                        </span>
                        <span class="text-sm font-black leading-6 text-[#0b1f4b]">{{ $feature[1] }}<span class="block text-xs font-bold text-slate-500">{{ $feature[2] }}</span></span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Featured projects --}}
    <section id="projects" class="bg-white pb-6 pt-3 sm:pb-8 sm:pt-3.5">
        <div class="container-site">
            <div class="home-rail-shell" @if ($featuredProjects->count() > 1) data-home-rail @endif>
                <div class="grid grid-cols-2 items-center gap-x-3 gap-y-3 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] sm:gap-y-0" dir="ltr">
                    <div class="order-2 flex items-center justify-start sm:order-1">
                        @if ($featuredProjects->count() > 1)
                            <div class="flex items-center gap-2">
                                <button type="button" data-rail-prev aria-label="{{ $label('پروژه قبلی', 'Previous projects', 'المشاريع السابقة') }}" class="home-rail-arrow">‹</button>
                                <button type="button" data-rail-next aria-label="{{ $label('پروژه بعدی', 'Next projects', 'المشاريع التالية') }}" class="home-rail-arrow">›</button>
                            </div>
                        @endif
                    </div>

                    <div class="col-span-2 order-1 text-center sm:col-span-1 sm:order-2" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
                        <h2 class="pm-section-title">{{ $label('پروژه‌های ویژه', 'Featured projects', 'مشاريع مميزة') }} {{ $siteName }}</h2>
                        <p class="pm-section-sub mt-1">{{ $label('مشخصات هر پروژه را بررسی کنید و برای اطلاعات بیشتر وارد صفحه اختصاصی آن شوید.', 'Review each project and open its page for more information.', 'راجع تفاصيل كل مشروع وافتح صفحته لمزيد من المعلومات.') }}</p>
                    </div>

                    <div class="order-3 flex justify-end">
                        <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="pm-pill-link whitespace-nowrap" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
                            {{ $label('مشاهده همه پروژه‌ها', 'View all projects', 'عرض جميع المشاريع') }}
                            <x-heroicon-o-arrow-left class="{{ $arrow }}" />
                        </a>
                    </div>
                </div>

                @if ($featuredProjects->isNotEmpty())
                    <div class="mt-4">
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
                    <div class="mt-4 grid gap-5 rounded-2xl border border-dashed border-slate-300 bg-white p-8 sm:grid-cols-[auto_1fr] sm:items-center sm:p-10">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-heroicon-o-building-office-2 class="h-8 w-8" /></div>
                        <div>
                            <h3 class="text-lg font-black text-slate-900">{{ $label('پروژه‌ها در حال آماده‌سازی هستند', 'Projects are being prepared', 'المشاريع قيد الإعداد') }}</h3>
                            <p class="mt-2 text-sm leading-8 text-slate-600">{{ $label('به‌محض تکمیل و تأیید اطلاعات، پروژه‌ها در همین بخش نمایش داده می‌شوند. برای دریافت اطلاعات بیشتر با ما در ارتباط باشید.', 'Projects will appear here once their information is complete and approved. Contact us for further information.', 'ستظهر المشاريع هنا بعد استكمال معلوماتها واعتمادها. تواصل معنا لمزيد من المعلومات.') }}</p>
                            <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-4 inline-flex text-sm font-extrabold text-brand-700 hover:underline">{{ $label('ارتباط با پردیس متر', 'Contact Pardis Meter', 'تواصل مع پردیس متر') }}</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Why Pardis Meter: figures on the start side, copy in the middle, photo fading in behind the copy --}}
    @php
        $whyUploadedImage = \App\Support\SiteSettings::get('why_pardis_meter_image');
        $whyStorage = \Illuminate\Support\Facades\Storage::disk('public');
        $whyPhoto = filled($whyUploadedImage) && $whyStorage->exists($whyUploadedImage)
            ? $whyStorage->url($whyUploadedImage)
            : (file_exists(public_path('images/why-pardis-meter.jpg'))
                ? asset('images/why-pardis-meter.jpg')
                : ($showcaseProject ? $whyStorage->url($showcaseProject->cover_image) : null));
    @endphp
    <section class="bg-white py-3 sm:py-4">
        <div class="container-site">
            <div class="pm-why">
                <div class="pm-why__photo" aria-hidden="true">
                    @if ($whyPhoto)
                        <img src="{{ $whyPhoto }}" alt="" loading="lazy">
                    @else
                        <div class="pm-why__photo-fallback"><x-heroicon-o-building-office-2 class="h-20 w-20" /></div>
                    @endif
                </div>

                {{-- Real figures from the database; they count up when the section scrolls into view --}}
                <div class="pm-why__stats">
                    @foreach ([
                        [$projectStats['active_projects'] ?? 0, $label('پروژه فعال', 'Active projects', 'مشاريع نشطة'), 'bolt'],
                        [$projectStats['projects'] ?? 0, $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة'), 'building'],
                        [$projectStats['units'] ?? 0, $label('واحد معرفی‌شده', 'Listed units', 'وحدات معروضة'), 'home'],
                    ] as $stat)
                        <div class="pm-why__stat">
                            @if ($stat[2] === 'bolt') <x-heroicon-o-bolt class="pm-why__stat-icon" />
                            @elseif ($stat[2] === 'building') <x-heroicon-o-building-office-2 class="pm-why__stat-icon" />
                            @else <x-heroicon-o-home-modern class="pm-why__stat-icon" /> @endif
                            <strong data-count-up="{{ (int) $stat[0] }}">{{ number_format($stat[0]) }}</strong>
                            <span>{{ $stat[1] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pm-why__copy">
                    <h2 class="pm-why__title">{{ $label('چرا پردیس متر؟', 'Why Pardis Meter?', 'لماذا پردیس متر؟') }}</h2>
                    <p class="pm-why__lead">{{ $label('انتخاب آگاهانه، با تصویر روشن از هر پروژه', 'Make informed choices with a clear view of every project', 'اختر بوعي مع صورة واضحة عن كل مشروع') }}</p>
                    <ul class="why-home-benefits">
                        <li><span>✓</span>{{ $label('خرید متری با مبلغ و متراژ دلخواه', 'Choose the area and amount that suit you', 'اختر المساحة والمبلغ المناسبين لك') }}</li>
                        <li><span>✓</span>{{ $label('امکان بررسی مشارکت در پروژه‌های بزرگ‌تر', 'Explore taking part in larger projects', 'إمكانية دراسة المشاركة في مشاريع أكبر') }}</li>
                        <li><span>✓</span>{{ $label('اطلاعات و تصاویر اختصاصی هر پروژه', 'Dedicated information and images for every project', 'معلومات وصور مخصصة لكل مشروع') }}</li>
                        <li><span>✓</span>{{ $label('ثبت درخواست و پیگیری در پنل شخصی', 'Submit requests and follow them in your personal panel', 'تسجيل الطلبات ومتابعتها في لوحتك الشخصية') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Homepage investment calculator --}}
    <section class="bg-[#f4f7fc] py-8 sm:py-10" aria-labelledby="home-investment-calculator-title">
        <div class="container-site">
            @if ($calculatorProjects->isNotEmpty())
                <script>
                    window.homeInvestmentCalculator = function (projects, messages) {
                        const latin = (value) => String(value ?? '')
                            .replace(/[۰-۹]/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))
                            .replace(/[٠-٩]/g, (digit) => '٠١٢٣٤٥٦٧٨٩'.indexOf(digit))
                            .replace(/[٬،,]/g, '')
                            .replace(/٫/g, '.');

                        return {
                            projects,
                            messages,
                            projectId: String(projects[0]?.id ?? ''),
                            mode: 'amount',
                            amountInput: '',
                            areaInput: '',
                            get project() {
                                return this.projects.find((item) => String(item.id) === String(this.projectId)) || null;
                            },
                            get pricePerMeter() {
                                return this.project ? Number(this.project.pricePerMeter) || 0 : 0;
                            },
                            get amount() {
                                if (this.mode === 'amount') {
                                    const value = Number.parseInt(latin(this.amountInput).replace(/[^0-9]/g, ''), 10);
                                    return Number.isFinite(value) ? value : 0;
                                }
                                return Math.round(this.area * this.pricePerMeter);
                            },
                            get area() {
                                if (this.mode === 'area') {
                                    const value = Number.parseFloat(latin(this.areaInput).replace(/[^0-9.]/g, ''));
                                    return Number.isFinite(value) ? value : 0;
                                }
                                return this.pricePerMeter > 0
                                    ? Math.round((this.amount / this.pricePerMeter) * 100) / 100
                                    : 0;
                            },
                            get error() {
                                if (!this.project || !this.pricePerMeter || this.amount <= 0) return '';
                                if (this.project.minimumAmount > 0 && this.amount < this.project.minimumAmount) {
                                    return this.messages.minimum.replace(':amount', this.fmt(this.project.minimumAmount));
                                }
                                if (this.project.remainingArea !== null && this.area > this.project.remainingArea + 0.0001) {
                                    return this.messages.capacity.replace(':area', this.fmt(this.project.remainingArea, 2));
                                }
                                return '';
                            },
                            get valid() {
                                return this.amount > 0 && this.area > 0 && !this.error;
                            },
                            changeMode(mode) {
                                if (mode === this.mode) return;
                                if (mode === 'area') this.areaInput = this.area > 0 ? String(this.area) : '';
                                else this.amountInput = this.amount > 0 ? String(this.amount) : '';
                                this.mode = mode;
                            },
                            changeProject() {
                                this.amountInput = '';
                                this.areaInput = '';
                            },
                            fmt(value, decimals = 0) {
                                return Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: decimals });
                            },
                        };
                    };
                </script>

                <div class="pm-home-calculator" data-home-investment-calculator x-data="homeInvestmentCalculator(@js($calculatorProjects), @js([
                    'minimum' => $label('حداقل مبلغ این پروژه :amount تومان است.', 'The minimum amount for this project is :amount Toman.', 'الحد الأدنى لهذا المشروع هو :amount تومان.'),
                    'capacity' => $label('متراژ درخواستی بیشتر از ظرفیت باقی‌مانده (:area مترمربع) است.', 'The requested area exceeds the remaining capacity (:area m²).', 'المساحة المطلوبة تتجاوز السعة المتبقية (:area م²).'),
                ]))">
                    <div class="pm-home-calculator__intro">
                        <span class="pm-home-calculator__eyebrow">{{ $label('محاسبه آنلاین', 'ONLINE CALCULATOR', 'حاسبة فورية') }}</span>
                        <h2 id="home-investment-calculator-title">{{ $label('ماشین‌حساب خرید متری', 'Property area calculator', 'حاسبة شراء المساحة العقارية') }}</h2>
                        <p>{{ $label('مبلغی را که در نظر دارید وارد کنید تا متراژ قابل خرید را ببینید؛ یا متراژ دلخواه را وارد کنید تا مبلغ تقریبی محاسبه شود.', 'Enter your budget to estimate the area you can purchase, or enter an area to estimate the amount.', 'أدخل ميزانيتك لتقدير المساحة التي يمكنك شراؤها، أو أدخل المساحة لحساب المبلغ التقريبي.') }}</p>
                        <div class="pm-home-calculator__note">
                            <x-heroicon-o-information-circle class="h-5 w-5 shrink-0" />
                            <span>{{ $label('برآورد بر اساس قیمت پایه ثبت‌شده پروژه است؛ قیمت واحدها و طبقات ممکن است متفاوت باشد. این ابزار پرداخت یا سفارش ثبت نمی‌کند.', 'An estimate based on the project’s registered base price. Unit and floor prices may differ. This tool does not submit an order or payment.', 'تقدير وفق السعر الأساسي المسجل للمشروع؛ وقد تختلف أسعار الوحدات والطوابق. هذه الأداة لا تسجل طلباً ولا تنفذ دفعاً.') }}</span>
                        </div>
                    </div>

                    <div class="pm-home-calculator__panel">
                        @if ($calculatorProjects->count() > 1)
                            <label class="pm-home-calculator__label" for="home-calculator-project">{{ $label('انتخاب پروژه', 'Select a project', 'اختر المشروع') }}</label>
                            <select id="home-calculator-project" x-model="projectId" @change="changeProject()" class="pm-home-calculator__select">
                                @foreach ($calculatorProjects as $calculatorProject)
                                    <option value="{{ $calculatorProject['id'] }}">{{ $calculatorProject['title'] }}</option>
                                @endforeach
                            </select>
                        @else
                            <p class="pm-home-calculator__label">{{ $label('پروژه قابل محاسبه', 'Project', 'المشروع') }}</p>
                            <p class="pm-home-calculator__project" x-text="project ? project.title : ''">{{ $calculatorProjects->first()['title'] }}</p>
                        @endif

                        <div class="pm-home-calculator__price">
                            <span>{{ $label('قیمت مبنا برای هر مترمربع', 'Base price per m²', 'السعر الأساسي للمتر المربع') }}</span>
                            <strong><bdi x-text="fmt(pricePerMeter)"></bdi> {{ $label('تومان', 'Toman', 'تومان') }}</strong>
                        </div>

                        <div class="pm-home-calculator__switch" role="group" aria-label="{{ $label('روش محاسبه', 'Calculation method', 'طريقة الحساب') }}">
                            <button type="button" @click="changeMode('amount')" :class="mode === 'amount' ? 'is-active' : ''">{{ $label('محاسبه با مبلغ', 'Calculate by amount', 'احسب حسب المبلغ') }}</button>
                            <button type="button" @click="changeMode('area')" :class="mode === 'area' ? 'is-active' : ''">{{ $label('محاسبه با متراژ', 'Calculate by area', 'احسب حسب المساحة') }}</button>
                        </div>

                        <div class="pm-home-calculator__field" x-show="mode === 'amount'">
                            <label for="home-calculator-amount">{{ $label('مبلغ موردنظر شما', 'Your budget', 'المبلغ الذي تحدده') }} ({{ $label('تومان', 'Toman', 'تومان') }})</label>
                            <input id="home-calculator-amount" type="text" inputmode="numeric" x-model="amountInput" autocomplete="off" placeholder="مثلاً ۵۰۰۰۰۰۰۰" dir="auto">
                        </div>
                        <div class="pm-home-calculator__field" x-show="mode === 'area'" x-cloak>
                            <label for="home-calculator-area">{{ $label('متراژ موردنظر شما', 'Area you want', 'المساحة المطلوبة') }} ({{ $label('مترمربع', 'm²', 'م²') }})</label>
                            <input id="home-calculator-area" type="text" inputmode="decimal" x-model="areaInput" autocomplete="off" placeholder="مثلاً ۱۰" dir="auto">
                        </div>

                        <p class="pm-home-calculator__error" x-show="error" x-text="error" x-cloak></p>

                        <div class="pm-home-calculator__results">
                            <div>
                                <span>{{ $label('متراژ قابل خرید', 'Estimated area', 'المساحة المقدرة') }}</span>
                                <strong><bdi x-text="fmt(area, 2)"></bdi> {{ $label('مترمربع', 'm²', 'م²') }}</strong>
                            </div>
                            <div>
                                <span>{{ $label('مبلغ تقریبی', 'Estimated amount', 'المبلغ التقديري') }}</span>
                                <strong><bdi x-text="fmt(amount)"></bdi> {{ $label('تومان', 'Toman', 'تومان') }}</strong>
                            </div>
                        </div>

                        <div class="pm-home-calculator__meta">
                            <span x-show="project && project.minimumAmount > 0">
                                {{ $label('حداقل مبلغ:', 'Minimum:', 'الحد الأدنى:') }}
                                <bdi x-text="project ? fmt(project.minimumAmount) : '—'"></bdi> {{ $label('تومان', 'Toman', 'تومان') }}
                            </span>
                            <span x-show="project && project.remainingArea !== null">
                                {{ $label('ظرفیت باقی‌مانده:', 'Remaining area:', 'المساحة المتبقية:') }}
                                <bdi x-text="project ? fmt(project.remainingArea, 2) : '—'"></bdi> {{ $label('مترمربع', 'm²', 'م²') }}
                            </span>
                        </div>

                        <a class="pm-home-calculator__link" :href="project ? project.url : '#'" :class="project ? '' : 'pointer-events-none opacity-50'">
                            {{ $label('مشاهده جزئیات پروژه', 'View project details', 'عرض تفاصيل المشروع') }}
                            <x-heroicon-o-arrow-left class="h-4 w-4 {{ $arrow }}" />
                        </a>
                    </div>
                </div>
            @else
                <div class="pm-home-calculator__empty">
                    <h2 id="home-investment-calculator-title">{{ $label('ماشین‌حساب خرید متری', 'Property area calculator', 'حاسبة شراء المساحة العقارية') }}</h2>
                    <p>{{ $label('در حال حاضر پروژه‌ای با پذیرش فعال و قیمت ثبت‌شده برای محاسبه وجود ندارد.', 'There are currently no open projects with a registered price to calculate.', 'لا توجد حالياً مشاريع مفتوحة ذات سعر مسجل لإجراء الحساب.') }}</p>
                </div>
            @endif
        </div>
    </section>

    {{-- Latest articles and customer testimonials --}}
    <section class="bg-white pb-10 pt-8 sm:pb-12 sm:pt-10">
        <div class="container-site">
            <div class="home-community-layout">
                <div class="home-community-articles">
                    <div class="home-community-heading">
                        <div>
                            <h2 class="text-lg font-black text-slate-950 sm:text-xl">{{ $label('آخرین اخبار و مقالات', 'News and articles', 'آخر الأخبار والمقالات') }}</h2>
                        </div>
                        <a href="{{ route('articles.index', ['locale' => $locale]) }}" class="home-community-link">{{ $label('همه مقالات', 'All articles', 'كل المقالات') }} <x-heroicon-o-arrow-left class="{{ $arrow }}" /></a>
                    </div>
                    @if ($latestArticles->isNotEmpty())
                        <div class="home-article-grid">
                            @foreach ($latestArticles->take(3) as $article)
                                @php
                                    $articleImage = $article->featured_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image) : null;
                                    $articleTitle = $article->getTranslation('title', $locale);
                                @endphp
                                <article class="home-article-mini">
                                    <a href="{{ $article->getUrl($locale) }}" class="home-article-mini__image" tabindex="-1" aria-hidden="true">
                                        @if ($articleImage)
                                            <img src="{{ $articleImage }}" alt="" loading="lazy">
                                        @else
                                            <span><x-heroicon-o-newspaper class="h-8 w-8" /></span>
                                        @endif
                                    </a>
                                    <div class="home-article-mini__body">
                                        <h3><a href="{{ $article->getUrl($locale) }}">{{ $articleTitle }}</a></h3>
                                        <time>{{ \App\Support\LocalizedDate::format($article->published_at) }}</time>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="home-community-empty">{{ $label('مقاله‌ای برای نمایش منتشر نشده است.', 'No articles have been published yet.', 'لا توجد مقالات منشورة للعرض بعد.') }}</div>
                    @endif
                </div>
                <div class="home-community-testimonials">
                    <div class="home-community-heading">
                        <div>
                            <h2 class="text-lg font-black text-slate-950 sm:text-xl">{{ $label('نظرات مشتریان', 'Customer testimonials', 'آراء العملاء') }}</h2>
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

    {{-- بخش «در کنار شما هستیم» موقتاً طبق درخواست غیرفعال شده؛ برای بازگرداندن، شرط false را به true تغییر بده. --}}
    @if (false)
    {{-- Closing call to action --}}
    <section class="relative isolate overflow-hidden bg-gradient-to-l from-[#0a1d45] to-[#07142f] py-12 text-white sm:py-14">
        <div class="pointer-events-none absolute -top-24 right-0 -z-10 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl" aria-hidden="true"></div>
        <div class="container-site flex flex-col gap-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-black tracking-[.16em] text-brand-200">{{ $label('در کنار شما هستیم', 'WE ARE HERE TO HELP', 'نحن هنا لمساعدتك') }}</p>
                <h2 class="mt-3 font-display text-3xl font-black leading-relaxed text-white sm:text-4xl">{{ $label('درباره یک پروژه سؤال دارید؟', 'Have a question about a project?', 'هل لديك سؤال حول أحد المشاريع؟') }}</h2>
                <p class="mt-3 text-sm leading-8 text-slate-300">{{ $label('برای دریافت اطلاعات تکمیلی یا هماهنگی گفت‌وگو، با پردیس متر در ارتباط باشید.', 'Contact Pardis Meter to request further information or arrange a conversation.', 'تواصل مع پردیس متر لطلب معلومات إضافية أو تنسيق محادثة.') }}</p>
            </div>
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="pm-hero-btn shrink-0">
                {{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}
                <x-heroicon-o-arrow-left class="{{ $arrow }}" />
            </a>
        </div>
    </section>

    @endif
    {{-- بخش «پرسش‌های متداول» موقتاً طبق درخواست غیرفعال شده؛ برای بازگرداندن، شرط false را به true تغییر بده. --}}
    @if (false)
    {{-- FAQ --}}
    <section class="bg-[#f3f7fd] py-14 sm:py-18">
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
    @endif

@endsection
