@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
@endphp

@section('content')
    <section class="border-b border-slate-200 bg-white">
        <div class="container-site py-14 lg:py-20">
            <p class="text-sm font-bold text-teal-700">{{ $isFa ? 'پردیس متر · کاتالوگ املاک' : ($isAr ? 'پردیس متر · دليل العقارات' : 'PARDIS METER · PROPERTY CATALOG') }}</p>
            <h1 class="mt-4 text-3xl font-black leading-relaxed text-slate-950 sm:text-4xl">
                {{ $isFa ? 'پروژه‌ها و ساختمان‌های ملکی' : ($isAr ? 'المشاريع والمباني العقارية' : 'Property projects and buildings') }}
            </h1>
            <p class="mt-5 max-w-3xl text-base leading-8 text-slate-600">
                {{ $isFa
                    ? 'در این بخش می‌توانید مشخصات ساختمان‌ها و واحدهای معرفی‌شده را بررسی کنید. انتشار اطلاعات به معنی عرضه سهم یا پیشنهاد سرمایه‌گذاری نیست.'
                    : ($isAr
                        ? 'يمكنك هنا الاطلاع على مواصفات المباني والوحدات المعروضة. نشر المعلومات لا يعني طرح حصص أو تقديم عرض استثماري.'
                        : 'Review building and unit information in this catalogue. Published property information is not an offer of investment or ownership shares.') }}
            </p>
        </div>
    </section>

    <section class="bg-slate-50 py-12">
        <div class="container-site">
            @if ($projects->isEmpty())
                <div class="border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <x-heroicon-o-building-office-2 class="mx-auto h-12 w-12 text-slate-300" />
                    <h2 class="mt-5 text-xl font-black text-slate-800">
                        {{ $isFa ? 'هنوز پروژه‌ای برای معرفی منتشر نشده است' : ($isAr ? 'لم يتم نشر أي مشروع عقاري بعد' : 'No property projects have been published yet') }}
                    </h2>
                    <p class="mx-auto mt-3 max-w-xl text-sm leading-7 text-slate-500">
                        {{ $isFa ? 'پروژه‌ها پس از تکمیل مشخصات و بررسی اطلاعات در این صفحه قرار می‌گیرند.' : ($isAr ? 'ستظهر المشاريع هنا بعد استكمال بياناتها ومراجعتها.' : 'Projects will appear here after their details have been completed and reviewed.') }}
                    </p>
                    <a href="{{ route('contact', ['locale' => $locale]) }}" class="btn-primary mt-7 inline-flex px-6 py-3">
                        {{ $isFa ? 'ارتباط با ما' : ($isAr ? 'تواصل معنا' : 'Contact us') }}
                    </a>
                </div>
            @else
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $project)
                        <article class="overflow-hidden border border-slate-200 bg-white shadow-sm">
                            <a href="{{ $project->getUrl($locale) }}" class="block">
                                @if ($project->cover_image)
                                    <img src="{{ \\Illuminate\\Support\\Facades\\Storage::disk('public')->url($project->cover_image) }}"
                                         alt="{{ $project->getTranslation('title', $locale) }}" class="h-56 w-full object-cover">
                                @else
                                    <div class="flex h-56 items-center justify-center bg-slate-100 text-teal-700">
                                        <x-heroicon-o-building-office-2 class="h-14 w-14" />
                                    </div>
                                @endif
                            </a>
                            <div class="p-6">
                                <div class="flex flex-wrap gap-2 text-xs">
                                    <span class="bg-teal-50 px-2.5 py-1 font-bold text-teal-800">{{ $project->propertyTypeLabel() }}</span>
                                    <span class="bg-slate-100 px-2.5 py-1 font-semibold text-slate-600">{{ $project->statusLabel() }}</span>
                                </div>
                                <h2 class="mt-4 text-lg font-black text-slate-900">
                                    <a href="{{ $project->getUrl($locale) }}" class="hover:text-teal-800">{{ $project->getTranslation('title', $locale) }}</a>
                                </h2>
                                <p class="mt-2 line-clamp-3 text-sm leading-7 text-slate-600">{{ $project->getTranslation('short_description', $locale, false) }}</p>
                                <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-slate-500">
                                    @if ($project->city)<span>{{ $project->city }}{{ $project->neighborhood ? ' · ' . $project->neighborhood : '' }}</span>@endif
                                    @if ($project->built_area)<span>{{ number_format((float) $project->built_area) }} {{ $isFa ? 'مترمربع زیربنا' : ($isAr ? 'م² مساحة مبنية' : 'm² built area') }}</span>@endif
                                    <span>{{ number_format($project->listed_units_count) }} {{ $isFa ? 'واحد معرفی‌شده' : ($isAr ? 'وحدة معروضة' : 'listed units') }}</span>
                                </div>
                                <a href="{{ $project->getUrl($locale) }}" class="mt-6 inline-flex font-bold text-teal-800 hover:underline">
                                    {{ $isFa ? 'مشاهده مشخصات پروژه' : ($isAr ? 'عرض تفاصيل المشروع' : 'View project details') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
