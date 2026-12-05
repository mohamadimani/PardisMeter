@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

@section('content')
    <section class="relative overflow-hidden bg-slate-950 text-white">
        <div class="property-home-hero__grid pointer-events-none absolute inset-0 opacity-25" aria-hidden="true"></div>
        <div class="container-site relative grid gap-10 py-14 sm:py-20 lg:grid-cols-[1fr_auto] lg:items-end">
            <div class="max-w-3xl">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="text-sm font-bold text-brand-200 hover:text-white">
                    {{ $label('صفحه اصلی', 'Home', 'الرئيسية') }}
                </a>
                <p class="mt-8 text-xs font-extrabold tracking-[.18em] text-brand-300">{{ $label('کاتالوگ املاک پردیس متر', 'PARDIS METER PROPERTY CATALOGUE', 'دليل عقارات پردیس متر') }}</p>
                <h1 class="mt-4 text-3xl font-black leading-relaxed text-white sm:text-5xl">
                    {{ $label('پروژه‌ها و ساختمان‌های ملکی', 'Property projects and buildings', 'المشاريع والمباني العقارية') }}
                </h1>
                <p class="mt-5 max-w-2xl text-sm leading-8 text-slate-300 sm:text-base">
                    {{ $label(
                        'در این بخش، مشخصات پروژه‌های معرفی‌شده، تصاویر ساختمان‌ها و اطلاعات واحدهای منتخب را بررسی کنید.',
                        'Explore published property projects, building images, and information about selected units.',
                        'استكشف المشاريع العقارية المنشورة وصور المباني ومعلومات الوحدات المختارة.'
                    ) }}
                </p>
            </div>
            <div class="hidden h-36 w-36 items-center justify-center border border-white/15 bg-white/5 text-brand-200 lg:flex">
                <x-heroicon-o-building-office-2 class="h-16 w-16" />
            </div>
        </div>
    </section>

    <section class="bg-[#f5f7f5] py-12 sm:py-16">
        <div class="container-site">
            <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold text-slate-600">
                    {{ number_format($projects->count()) }}
                    {{ $label('پروژه منتشرشده', 'published projects', 'مشاريع منشورة') }}
                </p>
                <p class="text-xs text-slate-500">{{ $label('برای مشاهده جزئیات، هر پروژه را انتخاب کنید.', 'Select a project to view its details.', 'اختر مشروعاً لعرض تفاصيله.') }}</p>
            </div>

            @if ($projects->isEmpty())
                <div class="border border-dashed border-slate-300 bg-white px-6 py-16 text-center sm:px-10">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center bg-brand-50 text-brand-800">
                        <x-heroicon-o-building-office-2 class="h-8 w-8" />
                    </div>
                    <h2 class="mt-6 text-xl font-black text-slate-900">
                        {{ $label('هنوز پروژه‌ای برای معرفی منتشر نشده است', 'No projects have been published yet', 'لم يتم نشر أي مشروع بعد') }}
                    </h2>
                    <p class="mx-auto mt-3 max-w-xl text-sm leading-7 text-slate-600">
                        {{ $label('پروژه‌ها پس از تکمیل مشخصات و تأیید اطلاعات در این صفحه قرار می‌گیرند.', 'Projects will appear here after their details are complete and approved.', 'ستظهر المشاريع هنا بعد استكمال بياناتها واعتمادها.') }}
                    </p>
                    <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-7 inline-flex bg-brand-700 px-6 py-3 text-sm font-bold text-white transition hover:bg-brand-800">
                        {{ $label('ارتباط با پردیس متر', 'Contact Pardis Meter', 'تواصل مع پردیس متر') }}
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
