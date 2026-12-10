@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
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
        'profit_high' => $label('بیشترین سود', 'Highest return', 'أعلى عائد'),
    ];
@endphp

@section('content')
    <section class="relative overflow-hidden bg-brand-950 text-white">
        <div class="property-home-hero__grid pointer-events-none absolute inset-0 opacity-20" aria-hidden="true"></div>
        <div class="container-site relative py-7 sm:py-9">
            <a href="{{ route('home', ['locale' => $locale]) }}" class="text-xs font-bold text-brand-200 transition hover:text-white">
                {{ $label('صفحه اصلی', 'Home', 'الرئيسية') }}
            </a>
            <div class="mt-3 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-800/70 text-brand-100">
                    <x-heroicon-o-building-office-2 class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-[10px] font-extrabold tracking-[.16em] text-brand-300">{{ $label('کاتالوگ املاک پردیس متر', 'PARDIS METER PROPERTY CATALOGUE', 'دليل عقارات پردیس متر') }}</p>
                    <h1 class="mt-1 text-xl font-black leading-snug text-white sm:text-2xl">
                        {{ $label('پروژه‌ها و ساختمان‌های ملکی', 'Property projects and buildings', 'المشاريع والمباني العقارية') }}
                    </h1>
                </div>
            </div>
            <p class="mt-3 max-w-3xl text-xs leading-6 text-brand-100/80 sm:text-sm">
                {{ $label(
                    'مشخصات پروژه‌ها، تصاویر ساختمان‌ها و اطلاعات واحدهای منتخب را بررسی کنید.',
                    'Explore project details, building images, and selected units.',
                    'استكشف تفاصيل المشاريع وصور المباني والوحدات المختارة.'
                ) }}
            </p>
        </div>
    </section>

    <section class="bg-[#FBF2E7] py-7 sm:py-10">
        <div class="container-site">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold text-slate-600">
                    {{ number_format($projects->count()) }}
                    {{ $label('پروژه', 'projects', 'مشاريع') }}
                </p>
                <p class="text-xs text-slate-500">{{ $label('برای مشاهده جزئیات، هر پروژه را انتخاب کنید.', 'Select a project to view its details.', 'اختر مشروعاً لعرض تفاصيله.') }}</p>
            </div>

            <div class="mb-7 rounded-2xl border border-brand-200/70 bg-white p-3 shadow-sm sm:p-4">
                <div class="flex flex-wrap gap-2" aria-label="{{ $label('فیلتر وضعیت پروژه', 'Project status filters', 'مرشحات حالة المشروع') }}">
                    @foreach ($statusFilters as $key => $filterLabel)
                        <a href="{{ route('projects.index', array_filter(['locale' => $locale, 'status' => $key === 'all' ? null : $key, 'sort' => $sort === 'newest' ? null : $sort])) }}"
                           @class([
                               'inline-flex items-center rounded-full border px-3.5 py-2 text-xs font-bold transition sm:text-sm',
                               'border-brand-700 bg-brand-700 text-white shadow-sm' => $status === $key,
                               'border-brand-200 bg-brand-50 text-brand-900 hover:border-brand-400 hover:bg-brand-100' => $status !== $key,
                           ])>
                            {{ $filterLabel }}
                        </a>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <label for="project-sort" class="text-xs font-bold text-slate-600">{{ $label('مرتب‌سازی بر اساس', 'Sort by', 'ترتيب حسب') }}</label>
                    <form method="GET" action="{{ route('projects.index', ['locale' => $locale]) }}" class="flex items-center gap-2">
                        @if ($status !== 'all')
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        <select id="project-sort" name="sort" onchange="this.form.submit()" class="min-w-40 rounded-xl border border-brand-200 bg-brand-50 px-3 py-2 text-xs font-bold text-brand-950 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-200">
                            @foreach ($sortOptions as $key => $optionLabel)
                                <option value="{{ $key }}" @selected($sort === $key)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            @if ($projects->isEmpty())
                <div class="border border-dashed border-slate-300 bg-white px-6 py-16 text-center sm:px-10">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center bg-brand-50 text-brand-800">
                        <x-heroicon-o-building-office-2 class="h-8 w-8" />
                    </div>
                    <h2 class="mt-6 text-xl font-black text-slate-900">
                        {{ $label('پروژه‌ای با این فیلتر پیدا نشد', 'No projects match this filter', 'لا توجد مشاريع تطابق هذا المرشح') }}
                    </h2>
                    <p class="mx-auto mt-3 max-w-xl text-sm leading-7 text-slate-600">
                        {{ $label('فیلتر دیگری را انتخاب کنید یا همه پروژه‌ها را ببینید.', 'Try another filter or view all projects.', 'جرّب مرشحاً آخر أو اعرض كل المشاريع.') }}
                    </p>
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="mt-6 inline-flex rounded-xl bg-brand-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-brand-800">
                        {{ $label('نمایش همه پروژه‌ها', 'Show all projects', 'عرض كل المشاريع') }}
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $project)
                        @include('partials.property-project-card', ['project' => $project, 'locale' => $locale])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
