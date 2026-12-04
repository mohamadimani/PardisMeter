@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
@endphp

@section('content')
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-16 lg:py-24">
            <p class="text-sm font-bold text-teal-700">{{ $isFa ? 'پردیس متر' : 'PARDIS METER' }}</p>
            <h1 class="mt-4 text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">
                {{ $isFa ? 'فرصت‌های سرمایه‌گذاری ملکی' : 'Real estate investment opportunities' }}
            </h1>
            <p class="mt-5 max-w-2xl text-base leading-8 text-slate-600">
                {{ $isFa
                    ? 'این بخش برای معرفی پروژه‌ها و فرصت‌های سرمایه‌گذاری ملکی در نظر گرفته شده است. اطلاعات اولین پروژه پس از تکمیل بررسی‌ها و مدارک در همین صفحه منتشر می‌شود.'
                    : 'This section is reserved for property projects and investment opportunities. Information about the first project will be published here once the review and documentation are complete.' }}
            </p>
            <div class="mt-8 inline-flex items-center gap-3 border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                {{ $isFa ? 'در حال آماده‌سازی؛ هنوز فرصتی برای سرمایه‌گذاری منتشر نشده است.' : 'In preparation; no investment opportunity has been published yet.' }}
            </div>
            <div class="mt-9">
                <a href="{{ route('contact', ['locale' => $locale]) }}" class="btn-primary px-6 py-3">
                    {{ $isFa ? 'تماس با ما' : 'Contact us' }}
                </a>
            </div>
        </div>
    </section>
@endsection
