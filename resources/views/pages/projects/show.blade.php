@extends('layouts.app')

@php
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $title = $project->getTranslation('title', $locale);
    $cover = $project->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($project->cover_image) : null;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $unitCount = $project->units->count();
    $location = collect([$project->neighborhood, $project->city, $project->province])->filter()->implode('، ');
@endphp

@section('content')
    <section class="bg-[#f5f7f5] pb-14 pt-8 sm:pb-20 sm:pt-10">
        <div class="container-site">
            <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
                <x-heroicon-o-arrow-right class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                {{ $label('بازگشت به پروژه‌ها', 'Back to projects', 'العودة إلى المشاريع') }}
            </a>

            <div class="mt-7 grid gap-8 lg:grid-cols-[1.15fr_.85fr]">
                <div class="relative min-h-[300px] overflow-hidden bg-slate-200 sm:min-h-[460px]">
                    @if ($cover)
                        <img src="{{ $cover }}" alt="{{ $title }}" class="absolute inset-0 h-full w-full object-cover">
                    @else
                        <div class="property-image-placeholder property-image-placeholder--hero absolute inset-0 flex items-center justify-center">
                            <x-heroicon-o-building-office-2 class="relative z-10 h-28 w-28 text-white/90" />
                        </div>
                    @endif
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/80 to-transparent p-6 pt-20 sm:p-8 sm:pt-24">
                        <span class="inline-flex bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-800">{{ $project->propertyTypeLabel($locale) }}</span>
                        <p class="mt-3 text-sm font-semibold text-white/85">{{ $location ?: $label('اطلاعات موقعیت در دست تکمیل', 'Location details coming soon', 'تفاصيل الموقع قيد الاستكمال') }}</p>
                    </div>
                </div>

                <div class="flex flex-col justify-center bg-white p-6 sm:p-9">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-800">{{ $project->statusLabel($locale) }}</span>
                        @if ($project->is_featured)
                            <span class="bg-slate-900 px-3 py-1.5 text-xs font-bold text-white">{{ $label('پروژه منتخب', 'Featured project', 'مشروع مميز') }}</span>
                        @endif
                    </div>

                    <h1 class="mt-5 text-3xl font-black leading-[1.55] text-slate-950 sm:text-4xl">{{ $title }}</h1>
                    @if ($project->getTranslation('short_description', $locale, false))
                        <p class="mt-4 text-sm leading-8 text-slate-600 sm:text-base">{{ $project->getTranslation('short_description', $locale, false) }}</p>
                    @endif

                    <div class="mt-7 grid grid-cols-2 gap-3">
                        @if ($project->built_area)
                            <div class="bg-[#f5f7f5] p-4">
                                <span class="block text-xs text-slate-500">{{ $label('زیربنای کل', 'Built area', 'المساحة المبنية') }}</span>
                                <strong class="mt-2 block text-xl font-black text-slate-900">{{ number_format((float) $project->built_area) }} <small class="text-xs font-bold">{{ $label('مترمربع', 'm²', 'م²') }}</small></strong>
                            </div>
                        @endif
                        @if ($project->land_area)
                            <div class="bg-[#f5f7f5] p-4">
                                <span class="block text-xs text-slate-500">{{ $label('مساحت زمین', 'Land area', 'مساحة الأرض') }}</span>
                                <strong class="mt-2 block text-xl font-black text-slate-900">{{ number_format((float) $project->land_area) }} <small class="text-xs font-bold">{{ $label('مترمربع', 'm²', 'م²') }}</small></strong>
                            </div>
                        @endif
                        @if ($project->floors_count)
                            <div class="bg-[#f5f7f5] p-4">
                                <span class="block text-xs text-slate-500">{{ $label('تعداد طبقات', 'Floors', 'عدد الطوابق') }}</span>
                                <strong class="mt-2 block text-xl font-black text-slate-900">{{ number_format($project->floors_count) }}</strong>
                            </div>
                        @endif
                        <div class="bg-[#f5f7f5] p-4">
                            <span class="block text-xs text-slate-500">{{ $label('واحدهای معرفی‌شده', 'Listed units', 'الوحدات المعروضة') }}</span>
                            <strong class="mt-2 block text-xl font-black text-slate-900">{{ number_format($unitCount) }}</strong>
                        </div>
                    </div>

                    @if ($project->location_url)
                        <a href="{{ $project->location_url }}" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:underline">
                            <x-heroicon-o-map-pin class="h-4 w-4" />
                            {{ $label('مشاهده موقعیت روی نقشه', 'View map location', 'عرض الموقع على الخريطة') }}
                        </a>
                    @endif

                    <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-7 inline-flex items-center justify-center bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white transition hover:bg-brand-800">
                        {{ $label('درخواست اطلاعات بیشتر', 'Request more information', 'طلب مزيد من المعلومات') }}
                        <x-heroicon-o-arrow-left class="ms-2 h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
                    </a>
                </div>
            </div>
        </div>
    </section>

    @if ($project->construction_progress > 0)
        <section class="border-b border-slate-200 bg-white py-8">
            <div class="container-site">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-black text-slate-900">{{ $label('وضعیت پیشرفت ساخت', 'Construction progress', 'تقدم أعمال البناء') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $label('درصد ثبت‌شده برای آخرین وضعیت پروژه', 'Latest recorded project progress', 'آخر نسبة تقدم مسجلة للمشروع') }}</p>
                    </div>
                    <strong class="text-2xl font-black text-brand-800">{{ number_format($project->construction_progress) }}٪</strong>
                </div>
                <div class="mt-4 h-2.5 overflow-hidden bg-slate-100" role="progressbar" aria-valuenow="{{ $project->construction_progress }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full bg-brand-600" style="width: {{ min(100, max(0, $project->construction_progress)) }}%"></div>
                </div>
            </div>
        </section>
    @endif

    @if ($project->gallery)
        <section class="bg-white py-10 sm:py-14">
            <div class="container-site">
                <div class="mb-6">
                    <p class="text-xs font-extrabold tracking-[.16em] text-brand-800">{{ $label('تصاویر پروژه', 'PROJECT GALLERY', 'معرض صور المشروع') }}</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-950">{{ $label('نگاهی از نزدیک', 'A closer look', 'نظرة عن قرب') }}</h2>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($project->gallery as $image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="{{ $title }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($project->getTranslation('description', $locale, false) || $project->amenities || $project->getTranslation('address', $locale, false))
        <section class="bg-white py-10 sm:py-14">
            <div class="container-site grid gap-8 lg:grid-cols-[1fr_340px]">
                <div>
                    <p class="text-xs font-extrabold tracking-[.16em] text-brand-800">{{ $label('درباره پروژه', 'ABOUT THE PROJECT', 'حول المشروع') }}</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-950">{{ $label('مشخصات و معرفی', 'Overview and details', 'نظرة عامة والتفاصيل') }}</h2>
                    @if ($project->getTranslation('description', $locale, false))
                        <div class="mt-5 max-w-none text-sm leading-8 text-slate-700 sm:text-base">
                            {{ strip_tags($project->getTranslation('description', $locale, false)) }}
                        </div>
                    @endif
                    @if ($project->getTranslation('address', $locale, false))
                        <div class="mt-6 flex items-start gap-3 border-t border-slate-100 pt-5 text-sm leading-7 text-slate-600">
                            <x-heroicon-o-map-pin class="mt-1 h-5 w-5 shrink-0 text-brand-700" />
                            <span>{{ $project->getTranslation('address', $locale, false) }}</span>
                        </div>
                    @endif
                </div>

                @if ($project->amenities)
                    <aside class="bg-[#f5f7f5] p-6">
                        <h2 class="font-black text-slate-900">{{ $label('امکانات پروژه', 'Project amenities', 'مرافق المشروع') }}</h2>
                        <ul class="mt-5 grid gap-3 text-sm text-slate-700">
                            @foreach ($project->amenities as $amenity)
                                <li class="flex items-start gap-2">
                                    <x-heroicon-o-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-brand-700" />
                                    <span>{{ $amenity }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </section>
    @endif

    <section class="bg-[#f5f7f5] py-12 sm:py-16">
        <div class="container-site">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-extrabold tracking-[.16em] text-brand-800">{{ $label('واحدهای پروژه', 'PROJECT UNITS', 'وحدات المشروع') }}</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-950 sm:text-3xl">{{ $label('واحدهای معرفی‌شده', 'Listed units', 'الوحدات المعروضة') }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ $label('مشخصات واحدهایی که برای نمایش عمومی انتخاب شده‌اند.', 'Details of units selected for public display.', 'تفاصيل الوحدات المختارة للعرض العام.') }}</p>
                </div>
                <span class="bg-white px-4 py-2 text-sm font-bold text-slate-700">{{ number_format($unitCount) }} {{ $label('واحد', 'units', 'وحدات') }}</span>
            </div>

            @if ($project->units->isEmpty())
                <div class="mt-7 border border-dashed border-slate-300 bg-white p-8 text-sm leading-7 text-slate-600">
                    {{ $label('در حال حاضر واحدی برای نمایش عمومی انتخاب نشده است.', 'No units are currently selected for public display.', 'لا توجد وحدات مختارة للعرض العام حالياً.') }}
                </div>
            @else
                <div class="mt-7 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($project->units as $unit)
                        <article class="overflow-hidden border border-slate-200 bg-white">
                            @if ($unit->images)
                                <div class="grid grid-cols-2 gap-1 bg-slate-100">
                                    @foreach (array_slice($unit->images, 0, 2) as $image)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="{{ $unit->unit_number }}" loading="lazy" class="aspect-[5/3] w-full object-cover">
                                    @endforeach
                                </div>
                            @else
                                <div class="flex h-28 items-center gap-4 bg-slate-900 px-6 text-white">
                                    <x-heroicon-o-home-modern class="h-10 w-10 text-brand-300" />
                                    <div>
                                        <span class="block text-xs text-slate-300">{{ $label('شناسه واحد', 'UNIT NUMBER', 'رقم الوحدة') }}</span>
                                        <strong class="mt-1 block text-xl font-black">{{ $unit->unit_number }}</strong>
                                    </div>
                                </div>
                            @endif

                            <div class="p-6">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="font-black text-slate-900">{{ $unit->unitTypeLabel($locale) }} · {{ $unit->unit_number }}</h3>
                                    <span class="bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-800">{{ $unit->statusLabel($locale) }}</span>
                                </div>
                                <div class="mt-5 grid grid-cols-2 gap-x-3 gap-y-4 text-sm">
                                    @if ($unit->area)
                                        <div><span class="block text-xs text-slate-400">{{ $label('متراژ', 'Area', 'المساحة') }}</span><strong class="mt-1 block text-slate-800">{{ number_format((float) $unit->area) }} {{ $label('مترمربع', 'm²', 'م²') }}</strong></div>
                                    @endif
                                    @if ($unit->floor !== null)
                                        <div><span class="block text-xs text-slate-400">{{ $label('طبقه', 'Floor', 'الطابق') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->floor }}</strong></div>
                                    @endif
                                    @if ($unit->bedrooms !== null)
                                        <div><span class="block text-xs text-slate-400">{{ $label('اتاق خواب', 'Bedrooms', 'غرف النوم') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->bedrooms }}</strong></div>
                                    @endif
                                    @if ($unit->bathrooms !== null)
                                        <div><span class="block text-xs text-slate-400">{{ $label('سرویس بهداشتی', 'Bathrooms', 'الحمامات') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->bathrooms }}</strong></div>
                                    @endif
                                    @if ($unit->parking_count > 0)
                                        <div><span class="block text-xs text-slate-400">{{ $label('پارکینگ', 'Parking', 'مواقف السيارات') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->parking_count }}</strong></div>
                                    @endif
                                    @if ($unit->has_storage || $unit->has_balcony)
                                        <div><span class="block text-xs text-slate-400">{{ $label('امکانات', 'Features', 'المزايا') }}</span><strong class="mt-1 block text-slate-800">{{ collect([$unit->has_storage ? $label('انباری', 'Storage', 'مخزن') : null, $unit->has_balcony ? $label('بالکن', 'Balcony', 'شرفة') : null])->filter()->implode('، ') }}</strong></div>
                                    @endif
                                </div>

                                @if ($unit->getTranslation('description', $locale, false))
                                    <p class="mt-5 border-t border-slate-100 pt-4 text-sm leading-7 text-slate-600">{{ strip_tags($unit->getTranslation('description', $locale, false)) }}</p>
                                @endif

                                @if ($unit->plan_image)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($unit->plan_image) }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:underline">
                                        <x-heroicon-o-document-magnifying-glass class="h-4 w-4" />
                                        {{ $label('مشاهده نقشه واحد', 'View unit plan', 'عرض مخطط الوحدة') }}
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <p class="mt-8 border-s-4 border-amber-400 bg-amber-50 p-4 text-xs leading-6 text-amber-900">
                {{ $label('این صفحه صرفاً برای معرفی مشخصات ملک است و پیشنهاد سرمایه‌گذاری، عرضه سهم یا تضمین بازدهی محسوب نمی‌شود.', 'This page describes property details only. It is not an investment offer, a share offering, or a guarantee of returns.', 'هذه الصفحة للتعريف بمواصفات العقار فقط، ولا تُعد عرضاً استثمارياً أو طرحاً للحصص أو ضماناً للعوائد.') }}
            </p>
        </div>
    </section>
@endsection
