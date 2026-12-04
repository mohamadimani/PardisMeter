@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $siteName = \App\Support\SiteSettings::get('site_name', 'پردیس متر');
@endphp

@section('content')
    <section class="relative overflow-hidden bg-white">
        <div class="absolute inset-0 opacity-50" aria-hidden="true"
             style="background-image:linear-gradient(to right, #dce8e7 1px, transparent 1px),linear-gradient(to bottom, #dce8e7 1px, transparent 1px);background-size:56px 56px"></div>
        <div class="container-site relative grid min-h-[620px] items-center gap-12 py-20 lg:grid-cols-12 lg:py-28">
            <div class="lg:col-span-8">
                <div class="mb-6 inline-flex items-center gap-2 border border-teal-100 bg-teal-50 px-4 py-2 text-sm font-bold text-teal-800">
                    <span class="h-2 w-2 rounded-full bg-teal-600"></span>
                    {{ $isFa ? 'سامانه در حال آماده‌سازی' : 'Platform in preparation' }}
                </div>
                <h1 class="max-w-4xl text-4xl font-black leading-[1.5] text-slate-950 sm:text-5xl lg:text-6xl">
                    {{ $isFa ? 'نگاهی روشن‌تر به فرصت‌های سرمایه‌گذاری ملکی' : 'A clearer view of real estate investment opportunities' }}
                </h1>
                <p class="mt-7 max-w-2xl text-lg leading-9 text-slate-600">
                    {{ $isFa
                        ? 'پردیس متر در حال آماده‌سازی بستری برای معرفی پروژه‌های ملکی، دسترسی به اطلاعات هر پروژه و پیگیری منظم مراحل آن است. جزئیات هر فرصت پس از تکمیل بررسی‌ها و اسناد منتشر خواهد شد.'
                        : 'Pardis Meter is preparing a platform to present property projects, make project information accessible, and support structured progress tracking. Details will be published after the relevant reviews and documentation are complete.' }}
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="btn-primary px-6 py-3.5">
                        {{ $isFa ? 'مشاهده فرصت‌ها' : 'Explore opportunities' }}
                    </a>
                    <a href="{{ route('contact', ['locale' => $locale]) }}" class="inline-flex items-center border border-slate-300 bg-white px-6 py-3.5 font-bold text-slate-700 transition hover:border-teal-600 hover:text-teal-800">
                        {{ $isFa ? 'ارتباط با پردیس متر' : 'Contact Pardis Meter' }}
                    </a>
                </div>
                <p class="mt-8 max-w-2xl text-xs leading-6 text-slate-400">
                    {{ $isFa
                        ? 'اطلاعات این وب‌سایت در مرحله آماده‌سازی است و در حال حاضر هیچ پیشنهاد قطعی سرمایه‌گذاری یا وعده بازدهی ارائه نمی‌کند.'
                        : 'Website information is being prepared. No definitive investment offer or return promise is currently being made.' }}
                </p>
            </div>
            <div class="hidden lg:col-span-4 lg:flex lg:justify-center">
                <div class="relative flex h-72 w-72 items-center justify-center border border-teal-100 bg-teal-50/70">
                    <div class="absolute inset-5 border border-teal-200"></div>
                    <div class="absolute inset-10 border border-teal-200"></div>
                    <img src="{{ asset('images/pardis-meter-mark.svg') }}" alt="{{ $siteName }}" class="relative h-28 w-28">
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-slate-200 bg-slate-50 py-16">
        <div class="container-site">
            <div class="max-w-2xl">
                <p class="text-sm font-bold tracking-wide text-teal-700">{{ $isFa ? 'رویکرد پردیس متر' : 'THE PARDIS METER APPROACH' }}</p>
                <h2 class="mt-3 text-2xl font-black leading-relaxed text-slate-900 sm:text-3xl">
                    {{ $isFa ? 'اطلاعات روشن، مسیر قابل پیگیری، تصمیم آگاهانه' : 'Clear information, trackable progress, informed decisions' }}
                </h2>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ([
                    [$isFa ? 'شناخت پروژه' : 'Understand the project', $isFa ? 'مشخصات و اسناد هر فرصت باید پیش از معرفی در دسترس و قابل بررسی باشد.' : 'Project details and documents should be available for review before an opportunity is presented.'],
                    [$isFa ? 'پیگیری پیشرفت' : 'Track progress', $isFa ? 'گزارش مراحل اجرا باید به‌شکل منظم و قابل فهم ارائه شود.' : 'Project progress should be reported in a regular and understandable way.'],
                    [$isFa ? 'ارتباط مستقیم' : 'Direct communication', $isFa ? 'پرسش‌ها و درخواست‌های مخاطبان از مسیر مشخص دریافت و پیگیری می‌شود.' : 'Questions and requests should be received and followed up through a clear channel.']
                ] as $item)
                    <article class="border border-slate-200 bg-white p-7">
                        <div class="mb-5 h-1 w-12 bg-teal-600"></div>
                        <h3 class="text-lg font-extrabold text-slate-900">{{ $item[0] }}</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">{{ $item[1] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    @if ($featuredProjects->isNotEmpty())
        <section class="border-b border-slate-200 bg-white py-16">
            <div class="container-site">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-sm font-bold text-teal-700">{{ $isFa ? 'کاتالوگ املاک' : ($locale === 'ar' ? 'دليل العقارات' : 'PROPERTY CATALOG') }}</p>
                        <h2 class="mt-2 text-2xl font-black text-slate-950">{{ $isFa ? 'پروژه‌های معرفی‌شده' : ($locale === 'ar' ? 'المشاريع المعروضة' : 'Featured properties') }}</h2>
                    </div>
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="text-sm font-bold text-teal-800 hover:underline">
                        {{ $isFa ? 'مشاهده همه پروژه‌ها' : ($locale === 'ar' ? 'عرض جميع المشاريع' : 'View all projects') }}
                    </a>
                </div>

                <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featuredProjects as $project)
                        <a href="{{ $project->getUrl($locale) }}" class="group overflow-hidden border border-slate-200 bg-white transition hover:border-teal-300">
                            @if ($project->cover_image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($project->cover_image) }}"
                                     alt="{{ $project->getTranslation('title', $locale) }}" class="h-52 w-full object-cover">
                            @else
                                <div class="flex h-52 items-center justify-center bg-slate-100 text-teal-700">
                                    <x-heroicon-o-building-office-2 class="h-12 w-12" />
                                </div>
                            @endif
                            <div class="p-6">
                                <h3 class="font-black text-slate-900">{{ $project->getTranslation('title', $locale) }}</h3>
                                <p class="mt-2 line-clamp-2 text-sm leading-7 text-slate-600">{{ $project->getTranslation('short_description', $locale, false) }}</p>
                                <p class="mt-4 text-xs font-semibold text-teal-800">
                                    {{ number_format($project->listed_units_count) }} {{ $isFa ? 'واحد قابل معرفی' : ($locale === 'ar' ? 'وحدة معروضة' : 'listed units') }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
