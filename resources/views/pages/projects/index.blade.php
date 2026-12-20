@extends('layouts.app')

@php
    use App\Support\Digits;

    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $arrow = $isFa || $isAr ? '' : 'rotate-180';
    $num = fn ($value) => Digits::localize(number_format((int) $value));

    $statusFilters = [
        'all' => $label('همه پروژه‌ها', 'All projects', 'كل المشاريع'),
        'open' => $label('در حال جذب سرمایه', 'Accepting investments', 'جارٍ استقبال الاستثمارات'),
        'coming_soon' => $label('به‌زودی آغاز می‌شود', 'Coming soon', 'يبدأ قريباً'),
        'closed' => $label('تکمیل ظرفیت سرمایه‌گذاری', 'Fully subscribed', 'اكتمل التمويل الاستثماري'),
    ];
    $sortOptions = [
        'newest' => $label('جدیدترین', 'Newest', 'الأحدث'),
        'price_low' => $label('کمترین قیمت', 'Lowest price', 'السعر الأقل'),
        'price_high' => $label('بیشترین قیمت', 'Highest price', 'السعر الأعلى'),
        'profit_high' => $label('بیشترین اختلاف با قیمت منطقه', 'Largest gap to area price', 'أكبر فارق عن سعر المنطقة'),
    ];
    $typeLabels = [
        'residential' => $label('مسکونی', 'Residential', 'سكني'),
        'commercial' => $label('تجاری', 'Commercial', 'تجاري'),
        'office' => $label('اداری', 'Office', 'مكتبي'),
        'mixed' => $label('مختلط', 'Mixed use', 'متعدد الاستخدامات'),
    ];
    $stageLabels = [
        'planning' => $label('در مرحله برنامه‌ریزی', 'In planning', 'قيد التخطيط'),
        'under_construction' => $label('در حال ساخت', 'Under construction', 'قيد الإنشاء'),
        'completed' => $label('تکمیل‌شده', 'Completed', 'مكتمل'),
        'paused' => $label('متوقف‌شده', 'On hold', 'متوقف'),
    ];

    $current = array_merge($filters, ['status' => $status, 'sort' => $sort]);
    $urlWith = fn (array $override = []) => route('projects.index', array_filter(
        array_merge(['locale' => $locale], $current, $override),
        fn ($value, $key) => $key === 'locale' || (filled($value) && $value !== 'all' && $value !== 'newest'),
        ARRAY_FILTER_USE_BOTH
    ));

    $activeFilters = collect([
        filled($filters['q']) ? ['key' => 'q', 'text' => $label('جستجو: ', 'Search: ', 'بحث: ').$filters['q']] : null,
        $filters['type'] ? ['key' => 'type', 'text' => $typeLabels[$filters['type']] ?? $filters['type']] : null,
        $filters['city'] ? ['key' => 'city', 'text' => $filters['city']] : null,
        $filters['stage'] ? ['key' => 'stage', 'text' => $stageLabels[$filters['stage']] ?? $filters['stage']] : null,
        $status !== 'all' ? ['key' => 'status', 'text' => $statusFilters[$status]] : null,
    ])->filter()->values();
    $isFiltered = $activeFilters->isNotEmpty() || $sort !== 'newest';
    $allCount = array_sum($statusCounts);
@endphp

@section('content')
    {{-- Page header --}}
    <section class="pm-page-hero pm-projects-page-hero">
        <div class="container-site relative">
            <nav class="pm-crumbs" aria-label="{{ $label('مسیر صفحه', 'Breadcrumb', 'مسار الصفحة') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}">{{ $label('صفحه اصلی', 'Home', 'الرئيسية') }}</a>
                <span aria-hidden="true">{{ $isFa || $isAr ? '‹' : '›' }}</span>
                <span class="text-[#f5c451]">{{ $label('پروژه‌های ملکی', 'Property projects', 'المشاريع العقارية') }}</span>
            </nav>
            <div class="mt-4 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="pm-page-hero__eyebrow">{{ $label('کاتالوگ پروژه‌های پردیس متر', 'PARDIS METER PROJECT CATALOGUE', 'دليل مشاريع پردیس متر') }}</p>
                    <h1>{{ $label('پروژه‌ها و ساختمان‌های ملکی', 'Property projects and buildings', 'المشاريع والمباني العقارية') }}</h1>
                    <p class="lead">{{ $label('مشخصات پروژه‌ها، تصاویر ساختمان‌ها و اطلاعات واحدهای منتخب را بررسی کنید، با فیلترها فهرست را محدود کنید و پروژه‌ی مناسب خود را پیدا کنید.', 'Explore project details, building images and selected units, narrow the list with filters and find the project that suits you.', 'استكشف تفاصيل المشاريع وصور المباني والوحدات المختارة، وضيّق القائمة بالمرشحات واعثر على المشروع المناسب.') }}</p>
                </div>
                <div class="pm-hero-stats">
                    <div class="pm-hero-stat"><strong>{{ $num($catalogue['projects']) }}</strong><span>{{ $label('پروژه منتشرشده', 'Published projects', 'مشاريع منشورة') }}</span></div>
                    <div class="pm-hero-stat"><strong>{{ $num($catalogue['open']) }}</strong><span>{{ $label('در حال جذب سرمایه', 'Accepting investments', 'جارٍ استقبال الاستثمارات') }}</span></div>
                    <div class="pm-hero-stat"><strong>{{ $num($catalogue['units']) }}</strong><span>{{ $label('واحد معرفی‌شده', 'Listed units', 'وحدات معروضة') }}</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="pm-listing">
        <div class="container-site"
             x-data="{
                 filtersOpen: {{ ($filters['type'] || $filters['city'] || $filters['stage']) ? 'true' : 'false' }},
                 view: 'grid',
                 init() { try { this.view = localStorage.getItem('pm-projects-view') || 'grid'; } catch (e) {} },
                 setView(value) { this.view = value; try { localStorage.setItem('pm-projects-view', value); } catch (e) {} }
             }">

            {{-- Filters: one GET form, everything is a plain link/param so results are shareable --}}
            <form method="GET" action="{{ route('projects.index', ['locale' => $locale]) }}" class="pm-filter" role="search" aria-label="{{ $label('فیلتر پروژه‌ها', 'Filter projects', 'تصفية المشاريع') }}">
                <div class="pm-filter__search">
                    <div class="pm-search">
                        <x-heroicon-o-magnifying-glass class="pm-search__icon" />
                        <label for="project-q" class="sr-only">{{ $label('جستجوی پروژه', 'Search projects', 'ابحث عن مشروع') }}</label>
                        <input id="project-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="60" autocomplete="off"
                               placeholder="{{ $label('جستجوی نام پروژه، شهر یا محله…', 'Search by project name, city or district…', 'ابحث باسم المشروع أو المدينة أو الحي…') }}">
                    </div>
                    <button type="submit" class="pm-btn">{{ $label('جستجو', 'Search', 'بحث') }}</button>
                    <button type="button" class="pm-filter__toggle" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="project-advanced-filters">
                        <x-heroicon-o-adjustments-horizontal class="h-5 w-5" />
                        <span>{{ $label('فیلترها', 'Filters', 'المرشحات') }}</span>
                    </button>
                </div>

                <div class="pm-tabs" role="radiogroup" aria-label="{{ $label('وضعیت سرمایه‌گذاری', 'Investment status', 'حالة الاستثمار') }}">
                    @foreach ($statusFilters as $key => $tabLabel)
                        <label class="pm-tab">
                            <input type="radio" name="status" value="{{ $key }}" @checked($status === $key) onchange="this.form.submit()">
                            <span>{{ $tabLabel }} <em>{{ $num($key === 'all' ? $allCount : ($statusCounts[$key] ?? 0)) }}</em></span>
                        </label>
                    @endforeach
                </div>

                <div id="project-advanced-filters" class="pm-filter__advanced" :class="{ 'is-open': filtersOpen }">
                    <label class="pm-field">
                        <span>{{ $label('نوع پروژه', 'Project type', 'نوع المشروع') }}</span>
                        <select name="type" onchange="this.form.submit()">
                            <option value="">{{ $label('همه انواع', 'All types', 'كل الأنواع') }}</option>
                            @foreach ($types as $typeKey)
                                <option value="{{ $typeKey }}" @selected($filters['type'] === $typeKey)>{{ $typeLabels[$typeKey] ?? $typeKey }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="pm-field">
                        <span>{{ $label('شهر', 'City', 'المدينة') }}</span>
                        <select name="city" onchange="this.form.submit()">
                            <option value="">{{ $label('همه شهرها', 'All cities', 'كل المدن') }}</option>
                            @foreach ($cities as $cityName)
                                <option value="{{ $cityName }}" @selected($filters['city'] === $cityName)>{{ $cityName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="pm-field">
                        <span>{{ $label('مرحله ساخت', 'Construction stage', 'مرحلة البناء') }}</span>
                        <select name="stage" onchange="this.form.submit()">
                            <option value="">{{ $label('همه مراحل', 'All stages', 'كل المراحل') }}</option>
                            @foreach ($stages as $stageKey)
                                <option value="{{ $stageKey }}" @selected($filters['stage'] === $stageKey)>{{ $stageLabels[$stageKey] ?? $stageKey }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="pm-field">
                        <span>{{ $label('مرتب‌سازی', 'Sort by', 'ترتيب حسب') }}</span>
                        <select name="sort" onchange="this.form.submit()">
                            @foreach ($sortOptions as $key => $optionLabel)
                                <option value="{{ $key }}" @selected($sort === $key)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($isFiltered)
                        <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="pm-reset">
                            <x-heroicon-o-x-mark class="h-4 w-4" />{{ $label('پاک کردن فیلترها', 'Clear filters', 'مسح المرشحات') }}
                        </a>
                    @endif
                </div>
            </form>

            {{-- Result summary, removable filter chips, grid/list switch --}}
            <div class="pm-toolbar">
                <p class="pm-toolbar__count" aria-live="polite">
                    <strong>{{ $num($projects->count()) }}</strong> {{ $label('پروژه یافت شد', 'projects found', 'مشروعاً') }}
                </p>
                @if ($activeFilters->isNotEmpty())
                    <div class="pm-active" aria-label="{{ $label('فیلترهای فعال', 'Active filters', 'المرشحات النشطة') }}">
                        @foreach ($activeFilters as $active)
                            <a href="{{ $urlWith([$active['key'] => null]) }}" class="pm-active__chip" title="{{ $label('حذف این فیلتر', 'Remove this filter', 'إزالة هذا المرشح') }}">
                                {{ $active['text'] }}<x-heroicon-o-x-mark class="h-3.5 w-3.5" />
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="pm-view" role="group" aria-label="{{ $label('نحوه نمایش', 'Layout', 'طريقة العرض') }}">
                    <button type="button" @click="setView('grid')" :class="{ 'is-active': view === 'grid' }" :aria-pressed="(view === 'grid').toString()" aria-label="{{ $label('نمای شبکه‌ای', 'Grid view', 'عرض شبكي') }}"><x-heroicon-o-squares-2x2 class="h-5 w-5" /></button>
                    <button type="button" @click="setView('list')" :class="{ 'is-active': view === 'list' }" :aria-pressed="(view === 'list').toString()" aria-label="{{ $label('نمای لیستی', 'List view', 'عرض قائمة') }}"><x-heroicon-o-list-bullet class="h-5 w-5" /></button>
                </div>
            </div>

            @if ($projects->isEmpty())
                <div class="pm-empty">
                    <span class="pm-empty__icon"><x-heroicon-o-building-office-2 class="h-8 w-8" /></span>
                    <h2>{{ $label('پروژه‌ای با این فیلترها پیدا نشد', 'No projects match these filters', 'لا توجد مشاريع تطابق هذه المرشحات') }}</h2>
                    <p>{{ $label('عبارت جستجو یا فیلترها را تغییر دهید، یا همه‌ی پروژه‌ها را ببینید.', 'Change the search or filters, or view all projects.', 'غيّر البحث أو المرشحات، أو اعرض كل المشاريع.') }}</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="pm-btn">{{ $label('نمایش همه پروژه‌ها', 'Show all projects', 'عرض كل المشاريع') }}</a>
                        <a href="{{ route('contact', ['locale' => $locale]) }}" class="pm-btn pm-btn--ghost">{{ $label('صحبت با تیم', 'Talk to the team', 'تحدث مع الفريق') }}</a>
                    </div>
                </div>
            @else
                <div class="pm-projects-grid" :data-view="view" data-view="grid">
                    @foreach ($projects as $project)
                        @include('partials.property-project-card', ['project' => $project, 'locale' => $locale])
                    @endforeach
                </div>
            @endif

            {{-- Help band --}}
            <div class="pm-help pm-projects-help">
                <div>
                    <h2>{{ $label('برای انتخاب پروژه سؤال دارید؟', 'Questions about choosing a project?', 'هل لديك أسئلة حول اختيار مشروع؟') }}</h2>
                    <p>{{ $label('برای دریافت اطلاعات بیشتر درباره‌ی پروژه‌ها با تیم ما در ارتباط باشید.', 'Get in touch with our team for more information about the projects.', 'تواصل مع فريقنا للحصول على مزيد من المعلومات عن المشاريع.') }}</p>
                </div>
                <a href="{{ route('contact', ['locale' => $locale]) }}" class="pm-hero-btn">
                    {{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}
                    <x-heroicon-o-arrow-left class="h-4 w-4 {{ $arrow }}" />
                </a>
            </div>
        </div>
    </section>
@endsection
