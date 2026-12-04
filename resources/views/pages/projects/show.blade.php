@extends('layouts.app')

@php
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $title = $project->getTranslation('title', $locale);
    $cover = $project->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($project->cover_image) : null;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

@section('content')
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-10 lg:py-14">
            <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="text-sm font-bold text-teal-800 hover:underline">
                ← {{ $label('بازگشت به کاتالوگ املاک', 'Back to property catalogue', 'العودة إلى دليل العقارات') }}
            </a>
            <div class="mt-7 grid gap-8 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    @if ($cover)
                        <img src="{{ $cover }}" alt="{{ $title }}" class="max-h-[520px] w-full object-cover">
                    @else
                        <div class="flex min-h-[300px] items-center justify-center bg-slate-100 text-teal-700">
                            <x-heroicon-o-building-office-2 class="h-20 w-20" />
                        </div>
                    @endif
                </div>
                <div class="lg:col-span-2">
                    <div class="flex flex-wrap gap-2">
                        <span class="bg-teal-50 px-3 py-1.5 text-xs font-bold text-teal-800">{{ $project->propertyTypeLabel() }}</span>
                        <span class="bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">{{ $project->statusLabel() }}</span>
                    </div>
                    <h1 class="mt-5 text-3xl font-black leading-relaxed text-slate-950">{{ $title }}</h1>
                    @if ($project->getTranslation('short_description', $locale, false))
                        <p class="mt-4 leading-8 text-slate-600">{{ $project->getTranslation('short_description', $locale, false) }}</p>
                    @endif
                    <dl class="mt-7 grid grid-cols-2 gap-4 border-y border-slate-200 py-5 text-sm">
                        @if ($project->city || $project->province)
                            <div><dt class="text-slate-400">{{ $label('موقعیت', 'Location', 'الموقع') }}</dt><dd class="mt-1 font-bold text-slate-800">{{ $project->city }}{{ $project->province ? '، ' . $project->province : '' }}</dd></div>
                        @endif
                        @if ($project->land_area)
                            <div><dt class="text-slate-400">{{ $label('مساحت زمین', 'Land area', 'مساحة الأرض') }}</dt><dd class="mt-1 font-bold text-slate-800">{{ number_format((float) $project->land_area) }} {{ $label('مترمربع', 'm²', 'م²') }}</dd></div>
                        @endif
                        @if ($project->built_area)
                            <div><dt class="text-slate-400">{{ $label('زیربنا', 'Built area', 'المساحة المبنية') }}</dt><dd class="mt-1 font-bold text-slate-800">{{ number_format((float) $project->built_area) }} {{ $label('مترمربع', 'm²', 'م²') }}</dd></div>
                        @endif
                        @if ($project->floors_count)
                            <div><dt class="text-slate-400">{{ $label('تعداد طبقات', 'Floors', 'عدد الطوابق') }}</dt><dd class="mt-1 font-bold text-slate-800">{{ $project->floors_count }}</dd></div>
                        @endif
                        @if ($project->construction_progress > 0)
                            <div><dt class="text-slate-400">{{ $label('پیشرفت ساخت', 'Construction progress', 'نسبة تقدم البناء') }}</dt><dd class="mt-1 font-bold text-slate-800">{{ $project->construction_progress }}٪</dd></div>
                        @endif
                        @if ($project->getTranslation('address', $locale, false))
                            <div class="col-span-2"><dt class="text-slate-400">{{ $label('نشانی', 'Address', 'العنوان') }}</dt><dd class="mt-1 font-bold text-slate-800">{{ $project->getTranslation('address', $locale, false) }}</dd></div>
                        @endif
                    </dl>
                    @if ($project->location_url)
                        <a href="{{ $project->location_url }}" target="_blank" rel="noopener noreferrer" class="btn-outline mt-6 inline-flex px-5 py-3">
                            {{ $label('مشاهده موقعیت روی نقشه', 'View map location', 'عرض الموقع على الخريطة') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @if ($project->gallery)
        <section class="bg-white py-8">
            <div class="container-site grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($project->gallery as $image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="{{ $title }}" class="h-48 w-full object-cover">
                @endforeach
            </div>
        </section>
    @endif

    @if ($project->getTranslation('description', $locale, false) || $project->amenities)
        <section class="bg-white py-12">
            <div class="container-site grid gap-8 lg:grid-cols-3">
                @if ($project->getTranslation('description', $locale, false))
                    <div class="max-w-none leading-8 text-slate-700 lg:col-span-2">{{ strip_tags($project->getTranslation('description', $locale, false)) }}</div>
                @endif
                @if ($project->amenities)
                    <div class="border border-slate-200 p-6">
                        <h2 class="font-black text-slate-900">{{ $label('امکانات پروژه', 'Project amenities', 'مرافق المشروع') }}</h2>
                        <ul class="mt-4 space-y-2 text-sm text-slate-600">
                            @foreach ($project->amenities as $amenity)
                                <li>• {{ $amenity }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="bg-slate-50 py-12">
        <div class="container-site">
            <h2 class="text-2xl font-black text-slate-950">{{ $label('واحدهای معرفی‌شده', 'Listed units', 'الوحدات المعروضة') }}</h2>
            <p class="mt-2 text-sm text-slate-500">{{ $label('مشخصات واحدهایی که برای نمایش عمومی انتخاب شده‌اند.', 'Details of units selected for public display.', 'تفاصيل الوحدات المختارة للعرض العام.') }}</p>

            @if ($project->units->isEmpty())
                <div class="mt-6 border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500">
                    {{ $label('در حال حاضر واحدی برای نمایش عمومی انتخاب نشده است.', 'No units are currently selected for public display.', 'لا توجد وحدات مختارة للعرض العام حالياً.') }}
                </div>
            @else
                <div class="mt-7 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($project->units as $unit)
                        <article class="border border-slate-200 bg-white p-6">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="font-black text-slate-900">{{ $unit->unitTypeLabel() }} · {{ $unit->unit_number }}</h3>
                                <span class="bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">{{ $unit->statusLabel() }}</span>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-3 text-sm text-slate-600">
                                @if ($unit->floor !== null)<div>{{ $label('طبقه', 'Floor', 'الطابق') }}: {{ $unit->floor }}</div>@endif
                                @if ($unit->area)<div>{{ $label('متراژ', 'Area', 'المساحة') }}: {{ number_format((float) $unit->area) }} {{ $label('مترمربع', 'm²', 'م²') }}</div>@endif
                                @if ($unit->bedrooms !== null)<div>{{ $label('خواب', 'Bedrooms', 'غرف النوم') }}: {{ $unit->bedrooms }}</div>@endif
                                @if ($unit->parking_count > 0)<div>{{ $label('پارکینگ', 'Parking', 'موقف سيارات') }}: {{ $unit->parking_count }}</div>@endif
                                @if ($unit->has_storage)<div>{{ $label('انباری دارد', 'Storage included', 'تتضمن مخزناً') }}</div>@endif
                                @if ($unit->has_balcony)<div>{{ $label('بالکن دارد', 'Balcony included', 'تتضمن شرفة') }}</div>@endif
                            </div>
                            @if ($unit->getTranslation('description', $locale, false))
                                <p class="mt-4 text-sm leading-7 text-slate-600">{{ strip_tags($unit->getTranslation('description', $locale, false)) }}</p>
                            @endif
                            @if ($unit->images)
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    @foreach ($unit->images as $image)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="{{ $unit->unit_number }}" class="h-24 w-full object-cover">
                                    @endforeach
                                </div>
                            @endif
                            @if ($unit->plan_image)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($unit->plan_image) }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex text-sm font-bold text-teal-800 hover:underline">
                                    {{ $label('مشاهده نقشه واحد', 'View unit plan', 'عرض مخطط الوحدة') }}
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            <p class="mt-8 border-s-4 border-amber-400 bg-amber-50 p-4 text-xs leading-6 text-amber-900">
                {{ $label('این صفحه صرفاً برای معرفی مشخصات ملک است و پیشنهاد سرمایه‌گذاری، عرضه سهم یا تضمین بازدهی محسوب نمی‌شود.', 'This page describes property details only. It is not an investment offer, a share offering, or a guarantee of returns.', 'هذه الصفحة للتعريف بمواصفات العقار فقط، ولا تُعد عرضاً استثمارياً أو طرحاً للحصص أو ضماناً للعوائد.') }}
            </p>
        </div>
    </section>

    <section class="bg-white py-12">
        <div class="container-site">
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="btn-primary inline-flex px-6 py-3">
                {{ $label('دریافت اطلاعات بیشتر', 'Request more information', 'طلب مزيد من المعلومات') }}
            </a>
        </div>
    </section>
@endsection
