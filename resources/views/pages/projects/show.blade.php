@extends('layouts.app')

@php
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $rtl = $isFa || $isAr;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $title = $project->getTranslation('title', $locale);
    $description = $project->getTranslation('description', $locale, false);
    $address = $project->getTranslation('address', $locale, false);
    $shortDescription = $project->getTranslation('short_description', $locale, false);
    $cover = $project->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($project->cover_image) : null;
    $unitCount = $project->units->count();
    $location = collect([$project->neighborhood, $project->city, $project->province])->filter()->implode('، ');
    $arrow = 'h-4 w-4 ' . ($rtl ? '' : 'rotate-180');
    $currency = $label('تومان', 'Toman', 'تومان');
    $sqm = $label('مترمربع', 'm²', 'م²');
    $money = fn ($v) => number_format((float) $v);

    $investOpen = $project->isInvestmentOpen();
    $investStatus = $project->investment_status;
    $statusClasses = [
        'open' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'coming_soon' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'closed' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ][$investStatus] ?? 'bg-slate-100 text-slate-600 ring-slate-200';

    $remainingMonths = $project->estimated_completion_date
        ? max(0, (int) now()->diffInMonths($project->estimated_completion_date, false))
        : null;

    $isVideoFile = $project->video_url && preg_match('/\.(mp4|webm)(\?.*)?$/i', $project->video_url);

    // Hero slider: cover image first, then gallery photos.
    $heroImages = collect([$project->cover_image])
        ->merge($project->gallery ?? [])
        ->filter()
        ->unique()
        ->map(fn ($path) => \Illuminate\Support\Facades\Storage::disk('public')->url($path))
        ->values();

    // Units that can be picked in the calculator (available + has area).
    $calcUnits = $project->units
        ->filter(fn ($u) => $u->status === 'available' && (float) $u->area > 0)
        ->map(fn ($u) => [
            'id' => $u->id,
            'label' => trim($u->unit_number . ' — ' . ($u->floor !== null ? $label('طبقه ', 'Floor ', 'الطابق ') . $u->floor . ' — ' : '') . number_format((float) $u->area) . ' ' . $sqm),
            'floor' => $u->floor,
            'area' => (float) $u->area,
            'ppm' => $project->pricePerMeterForFloor($u->floor),
        ])->values();

    $calcConfig = [
        'basePpm' => (int) ($project->pricePerMeterForFloor(null) ?? 0),
        'min' => (int) ($project->min_investment_amount ?? 0),
        'maxArea' => (float) ($project->investable_area ?? 0),
        'units' => $calcUnits,
        'msg' => [
            'min' => $label('حداقل مبلغ سرمایه‌گذاری :min تومان است.', 'The minimum investment is :min Toman.', 'الحد الأدنى للاستثمار :min تومان.'),
            'max' => $label('متراژ واردشده بیشتر از متراژ قابل‌عرضه است.', 'The area exceeds the available area.', 'المساحة المدخلة أكبر من المساحة المتاحة.'),
            'noPrice' => $label('قیمت برای این انتخاب ثبت نشده است.', 'No price is set for this selection.', 'لا يوجد سعر لهذا الاختيار.'),
        ],
    ];
@endphp

@section('content')
    <section class="bg-[#f7f9fc] pb-14 pt-8 sm:pb-20 sm:pt-10">
        <div class="container-site">
            <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
                <x-heroicon-o-arrow-right class="h-4 w-4 {{ $rtl ? '' : 'rotate-180' }}" />
                {{ $label('بازگشت به پروژه‌ها', 'Back to projects', 'العودة إلى المشاريع') }}
            </a>

            <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_400px] lg:items-start">
                {{-- Main column --}}
                <div class="min-w-0" x-data="{ tab: 'info' }">
                    <div class="relative overflow-hidden rounded-3xl bg-slate-200 shadow-soft">
                        @if ($investOpen)
                            <div class="absolute inset-x-0 top-0 z-10 bg-emerald-600 px-4 py-1.5 text-center text-xs font-bold text-white">
                                {{ $label('این پروژه در حال سرمایه‌پذیری است', 'This project is open for investment', 'هذا المشروع مفتوح للاستثمار') }}
                            </div>
                        @endif
                        @if ($heroImages->count() > 1)
                            <div class="homepage-image-slider group relative aspect-[16/9] w-full overflow-hidden bg-slate-900 sm:aspect-[16/8]"
                                 data-home-slider role="region" aria-roledescription="carousel"
                                 aria-label="{{ $label('تصاویر پروژه', 'Project images', 'صور المشروع') }}" tabindex="0">
                                @foreach ($heroImages as $index => $image)
                                    <figure class="absolute inset-0 transition-opacity duration-700 ease-in-out {{ $index === 0 ? 'opacity-100' : 'pointer-events-none opacity-0' }}"
                                            data-home-slide="{{ $index }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}">
                                        <img src="{{ $image }}" alt="{{ $title }}" class="absolute inset-0 h-full w-full object-cover"
                                             @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                                    </figure>
                                @endforeach
                                <button type="button" data-home-slider-prev aria-label="{{ $label('تصویر قبلی', 'Previous image', 'الصورة السابقة') }}"
                                        class="absolute start-3 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/40 bg-slate-950/35 text-xl text-white backdrop-blur transition hover:bg-slate-950/65">{{ $rtl ? '›' : '‹' }}</button>
                                <button type="button" data-home-slider-next aria-label="{{ $label('تصویر بعدی', 'Next image', 'الصورة التالية') }}"
                                        class="absolute end-3 top-1/2 z-20 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-white/40 bg-slate-950/35 text-xl text-white backdrop-blur transition hover:bg-slate-950/65">{{ $rtl ? '‹' : '›' }}</button>
                                <div class="absolute inset-x-0 bottom-4 z-20 flex justify-center gap-1.5" data-home-slider-dots>
                                    @foreach ($heroImages as $index => $image)
                                        <button type="button" data-home-slider-dot="{{ $index }}"
                                                aria-label="{{ $label('نمایش تصویر', 'Show image', 'عرض الصورة') }} {{ $index + 1 }}"
                                                aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                                                class="h-2 rounded-full transition-all {{ $index === 0 ? 'w-6 bg-white' : 'w-2 bg-white/55' }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="relative aspect-[16/9] w-full sm:aspect-[16/8]">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="{{ $title }}" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                                @else
                                    <div class="property-image-placeholder property-image-placeholder--hero absolute inset-0 flex items-center justify-center">
                                        <x-heroicon-o-building-office-2 class="relative z-10 h-28 w-28 text-white/90" />
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Tabs --}}
                    <div class="mt-8 flex gap-6 overflow-x-auto border-b border-slate-200 text-sm font-bold" role="tablist">
                        <button type="button" role="tab" @click="tab = 'info'" :aria-selected="tab === 'info'" :class="tab === 'info' ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-500 hover:text-slate-800'" class="-mb-px whitespace-nowrap border-b-2 pb-3">{{ $label('اطلاعات پروژه', 'Project info', 'معلومات المشروع') }}</button>
                        <button type="button" role="tab" @click="tab = 'units'" :aria-selected="tab === 'units'" :class="tab === 'units' ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-500 hover:text-slate-800'" class="-mb-px whitespace-nowrap border-b-2 pb-3">{{ $label('واحدها', 'Units', 'الوحدات') }} ({{ number_format($unitCount) }})</button>
                        <button type="button" role="tab" @click="tab = 'progress'" :aria-selected="tab === 'progress'" :class="tab === 'progress' ? 'border-brand-600 text-brand-800' : 'border-transparent text-slate-500 hover:text-slate-800'" class="-mb-px whitespace-nowrap border-b-2 pb-3">{{ $label('پیشرفت ساخت', 'Progress', 'التقدم') }}</button>
                    </div>

                    {{-- Tab: info --}}
                    <div x-show="tab === 'info'" class="mt-6 space-y-6">
                        @if ($project->video_url)
                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 sm:p-4">
                                @if ($isVideoFile)
                                    <video controls preload="metadata" class="aspect-video w-full rounded-xl bg-slate-900" @if ($cover) poster="{{ $cover }}" @endif>
                                        <source src="{{ $project->video_url }}">
                                    </video>
                                @else
                                    <a href="{{ $project->video_url }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 rounded-xl bg-slate-50 p-4 text-sm font-bold text-brand-800 hover:bg-brand-50">
                                        <x-heroicon-o-play-circle class="h-8 w-8" />
                                        {{ $label('مشاهده ویدیوی معرفی پروژه', 'Watch the project video', 'مشاهدة فيديو المشروع') }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if ($description || $shortDescription)
                            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                                <h2 class="text-lg font-black text-slate-950">{{ $label('درباره پروژه', 'About the project', 'حول المشروع') }}</h2>
                                <div class="mt-4 text-sm leading-8 text-slate-700 sm:text-base">{{ strip_tags($description ?: $shortDescription) }}</div>
                            </div>
                        @endif

                        @if ($project->amenities)
                            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                                <h2 class="text-lg font-black text-slate-950">{{ $label('امکانات پروژه', 'Project amenities', 'مرافق المشروع') }}</h2>
                                <ul class="mt-4 grid gap-3 text-sm text-slate-700 sm:grid-cols-2">
                                    @foreach ($project->amenities as $amenity)
                                        <li class="flex items-start gap-2"><x-heroicon-o-check-circle class="mt-0.5 h-4 w-4 shrink-0 text-brand-700" /><span>{{ $amenity }}</span></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($project->latitude && $project->longitude || $address || $project->location_url)
                            <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                                <h2 class="text-lg font-black text-slate-950">{{ $label('محل پروژه', 'Project location', 'موقع المشروع') }}</h2>
                                @if ($project->latitude && $project->longitude)
                                    @php
                                        $lat = (float) $project->latitude;
                                        $lng = (float) $project->longitude;
                                        $bbox = ($lng - 0.004) . ',' . ($lat - 0.0025) . ',' . ($lng + 0.004) . ',' . ($lat + 0.0025);
                                    @endphp
                                    <iframe title="{{ $title }}" loading="lazy" class="mt-4 h-72 w-full rounded-xl border border-slate-200"
                                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $bbox }}&amp;layer=mapnik&amp;marker={{ $lat }},{{ $lng }}"></iframe>
                                @endif
                                @if ($address)
                                    <div class="mt-4 flex items-start gap-3 text-sm leading-7 text-slate-600">
                                        <x-heroicon-o-map-pin class="mt-1 h-5 w-5 shrink-0 text-brand-700" /><span>{{ $address }}</span>
                                    </div>
                                @endif
                                @if ($project->location_url)
                                    <a href="{{ $project->location_url }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:underline">
                                        <x-heroicon-o-map-pin class="h-4 w-4" />{{ $label('مشاهده روی نقشه', 'View on map', 'عرض على الخريطة') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Tab: units --}}
                    <div x-show="tab === 'units'" x-cloak class="mt-6">
                        @if ($project->units->isEmpty())
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm leading-7 text-slate-600">
                                {{ $label('در حال حاضر واحدی برای نمایش عمومی انتخاب نشده است.', 'No units are currently selected for public display.', 'لا توجد وحدات مختارة للعرض العام حالياً.') }}
                            </div>
                        @else
                            <div class="grid gap-5 md:grid-cols-2">
                                @foreach ($project->units as $unit)
                                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                        @if ($unit->images)
                                            <div class="grid grid-cols-2 gap-1 bg-slate-100">
                                                @foreach (array_slice($unit->images, 0, 2) as $image)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="{{ $unit->unit_number }}" loading="lazy" class="aspect-[5/3] w-full object-cover">
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="flex h-24 items-center gap-4 bg-slate-900 px-6 text-white">
                                                <x-heroicon-o-home-modern class="h-9 w-9 text-brand-300" />
                                                <div>
                                                    <span class="block text-xs text-slate-300">{{ $label('شناسه واحد', 'UNIT NUMBER', 'رقم الوحدة') }}</span>
                                                    <strong class="mt-1 block text-lg font-black">{{ $unit->unit_number }}</strong>
                                                </div>
                                            </div>
                                        @endif
                                        <div class="p-6">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="font-black text-slate-900">{{ $unit->unitTypeLabel($locale) }} · {{ $unit->unit_number }}</h3>
                                                <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-800">{{ $unit->statusLabel($locale) }}</span>
                                            </div>
                                            <div class="mt-5 grid grid-cols-2 gap-x-3 gap-y-4 text-sm">
                                                @if ($unit->area)<div><span class="block text-xs text-slate-400">{{ $label('متراژ', 'Area', 'المساحة') }}</span><strong class="mt-1 block text-slate-800">{{ number_format((float) $unit->area) }} {{ $sqm }}</strong></div>@endif
                                                @if ($unit->floor !== null)<div><span class="block text-xs text-slate-400">{{ $label('طبقه', 'Floor', 'الطابق') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->floor }}</strong></div>@endif
                                                @if ($unit->bedrooms !== null)<div><span class="block text-xs text-slate-400">{{ $label('اتاق خواب', 'Bedrooms', 'غرف النوم') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->bedrooms }}</strong></div>@endif
                                                @if ($unit->bathrooms !== null)<div><span class="block text-xs text-slate-400">{{ $label('سرویس بهداشتی', 'Bathrooms', 'الحمامات') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->bathrooms }}</strong></div>@endif
                                                @if ($unit->parking_count > 0)<div><span class="block text-xs text-slate-400">{{ $label('پارکینگ', 'Parking', 'مواقف السيارات') }}</span><strong class="mt-1 block text-slate-800">{{ $unit->parking_count }}</strong></div>@endif
                                                @if ($unit->has_storage || $unit->has_balcony)<div><span class="block text-xs text-slate-400">{{ $label('امکانات', 'Features', 'المزايا') }}</span><strong class="mt-1 block text-slate-800">{{ collect([$unit->has_storage ? $label('انباری', 'Storage', 'مخزن') : null, $unit->has_balcony ? $label('بالکن', 'Balcony', 'شرفة') : null])->filter()->implode('، ') }}</strong></div>@endif
                                                @if ($project->pricePerMeterForFloor($unit->floor) && $unit->area)<div class="col-span-2"><span class="block text-xs text-slate-400">{{ $label('قیمت هر متر این طبقه', 'Price per m² on this floor', 'سعر المتر في هذا الطابق') }}</span><strong class="mt-1 block text-slate-800">{{ $money($project->pricePerMeterForFloor($unit->floor)) }} {{ $currency }}</strong></div>@endif
                                            </div>
                                            @if ($unit->getTranslation('description', $locale, false))
                                                <p class="mt-5 border-t border-slate-100 pt-4 text-sm leading-7 text-slate-600">{{ strip_tags($unit->getTranslation('description', $locale, false)) }}</p>
                                            @endif
                                            @if ($unit->plan_image)
                                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($unit->plan_image) }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:underline">
                                                    <x-heroicon-o-document-magnifying-glass class="h-4 w-4" />{{ $label('مشاهده نقشه واحد', 'View unit plan', 'عرض مخطط الوحدة') }}
                                                </a>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Tab: progress --}}
                    <div x-show="tab === 'progress'" x-cloak class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-black text-slate-900">{{ $label('وضعیت پیشرفت ساخت', 'Construction progress', 'تقدم أعمال البناء') }}</h2>
                                <p class="mt-1 text-sm text-slate-500">{{ $label('درصد ثبت‌شده برای آخرین وضعیت پروژه', 'Latest recorded project progress', 'آخر نسبة تقدم مسجلة للمشروع') }}</p>
                            </div>
                            <strong class="text-2xl font-black text-brand-800">{{ number_format($project->construction_progress ?? 0) }}٪</strong>
                        </div>
                        <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $project->construction_progress ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, max(0, (int) $project->construction_progress)) }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Side panel --}}
                <aside class="min-w-0 rounded-3xl border border-slate-200 bg-white p-6 shadow-soft sm:p-7 lg:sticky lg:top-24">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $statusClasses }}">{{ $project->investmentStatusLabel($locale) }}</span>
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-800">{{ $project->statusLabel($locale) }}</span>
                    </div>

                    <h1 class="mt-4 text-2xl font-black leading-[1.6] text-slate-950 sm:text-3xl">{{ $title }}</h1>
                    <p class="mt-1 text-sm font-semibold text-slate-500">{{ $project->propertyTypeLabel($locale) }}@if ($location) | {{ $location }}@endif</p>
                    @if ($project->builder_name)
                        <p class="mt-2 text-sm text-slate-500">{{ $label('سازنده', 'Builder', 'المنفّذ') }}: <strong class="text-brand-800">{{ $project->builder_name }}</strong></p>
                    @endif

                    @if ($project->duration_months || $remainingMonths !== null)
                        <div class="mt-5">
                            <div class="flex justify-between text-xs font-bold text-slate-500">
                                <span>@if ($project->duration_months){{ $label('کل مدت پروژه', 'Total duration', 'مدة المشروع') }}: {{ $project->duration_months }} {{ $label('ماه', 'months', 'شهر') }}@endif</span>
                                <span>@if ($remainingMonths !== null){{ $label('تا اتمام', 'To completion', 'حتى الإنجاز') }}: {{ $remainingMonths }} {{ $label('ماه', 'months', 'شهر') }}@endif</span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, max(0, (int) $project->construction_progress)) }}%"></div>
                            </div>
                        </div>
                    @endif

                    <dl class="mt-5 divide-y divide-slate-100 text-sm">
                        @foreach ([
                            [$label('تعداد طبقه', 'Floors', 'عدد الطوابق'), $project->floors_count ? number_format($project->floors_count) : null],
                            [$label('تعداد واحد', 'Units', 'عدد الوحدات'), $unitCount ? number_format($unitCount) : null],
                            [$label('زیربنای کل', 'Built area', 'المساحة المبنية'), $project->built_area ? number_format((float) $project->built_area) . ' ' . $sqm : null],
                            [$label('متراژ قابل‌عرضه', 'Available area', 'المساحة المتاحة'), $project->investable_area ? number_format((float) $project->investable_area) . ' ' . $sqm : null],
                            [$label('قیمت مبنا (هر متر)', 'Base price (per m²)', 'السعر الأساسي (للمتر)'), $project->base_price_per_meter ? $money($project->base_price_per_meter) . ' ' . $currency : null],
                            [$label('قیمت هر متر مشابه در منطقه', 'Similar area price (per m²)', 'سعر المتر المماثل بالمنطقة'), $project->similar_area_price_per_meter ? $money($project->similar_area_price_per_meter) . ' ' . $currency : null],
                            [$label('حداقل مبلغ سرمایه‌گذاری', 'Minimum investment', 'الحد الأدنى للاستثمار'), $project->min_investment_amount ? $money($project->min_investment_amount) . ' ' . $currency : null],
                        ] as $row)
                            @if ($row[1])
                                <div class="flex items-center justify-between gap-3 py-3"><dt class="text-slate-500">{{ $row[0] }}</dt><dd class="font-black text-slate-900">{{ $row[1] }}</dd></div>
                            @endif
                        @endforeach
                    </dl>

                    {{-- Calculator (step 4) --}}
                    @if ($investOpen)
                        <script>
                            window.investCalc = function (cfg) {
                                const latin = (s) => String(s ?? '')
                                    .replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                                    .replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
                                return {
                                    cfg, unitId: '', mode: 'area', areaInput: '', amountInput: '',
                                    get unit() { return this.cfg.units.find((u) => String(u.id) === String(this.unitId)) || null; },
                                    get ppm() { return this.unit ? (this.unit.ppm || 0) : this.cfg.basePpm; },
                                    get maxArea() { return this.unit ? this.unit.area : this.cfg.maxArea; },
                                    get area() {
                                        if (this.mode === 'area') {
                                            const a = parseFloat(latin(this.areaInput).replace(/[^0-9.]/g, ''));
                                            return isFinite(a) ? a : 0;
                                        }
                                        return this.ppm ? Math.round((this.amount / this.ppm) * 100) / 100 : 0;
                                    },
                                    get amount() {
                                        if (this.mode === 'amount') {
                                            const v = parseInt(latin(this.amountInput).replace(/[^0-9]/g, ''), 10);
                                            return isFinite(v) ? v : 0;
                                        }
                                        return Math.round(this.area * this.ppm);
                                    },
                                    get error() {
                                        if (!this.ppm) return this.cfg.msg.noPrice;
                                        if (this.amount <= 0) return '';
                                        if (this.cfg.min && this.amount < this.cfg.min) return this.cfg.msg.min.replace(':min', this.fmt(this.cfg.min));
                                        if (this.maxArea > 0 && this.area > this.maxArea + 0.0001) return this.cfg.msg.max;
                                        return '';
                                    },
                                    get valid() { return this.amount > 0 && !this.error; },
                                    fmt(n) { return Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
                                };
                            };
                        </script>

                        <div class="mt-6 rounded-2xl bg-brand-50/70 p-4 sm:p-5" x-data="investCalc(@js($calcConfig))">
                            <h2 class="text-sm font-black text-slate-900">{{ $label('محاسبه سرمایه‌گذاری', 'Investment calculator', 'حاسبة الاستثمار') }}</h2>
                            @if (session('investment_created'))
                                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs leading-6 text-emerald-800">
                                    {{ $label('درخواست شما با وضعیت «در انتظار پرداخت» ثبت شد.', 'Your request was saved as “Pending payment”.', 'تم تسجيل طلبك بحالة «بانتظار الدفع».') }}
                                    <strong class="block">{{ $label('کد پیگیری', 'Reference code', 'رمز المتابعة') }}: <span dir="ltr">{{ session('investment_created') }}</span></strong>
                                </div>
                            @endif
                            @if ($errors->any())
                                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs leading-6 text-rose-700">
                                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                                </div>
                            @endif

                            @if ($calcUnits->isNotEmpty())
                                <label class="mt-4 block text-xs font-bold text-slate-600">{{ $label('انتخاب واحد', 'Choose a unit', 'اختر وحدة') }}</label>
                                <select x-model="unitId" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800">
                                    <option value="">{{ $label('بر اساس قیمت مبنا', 'Base price', 'حسب السعر الأساسي') }}</option>
                                    @foreach ($calcUnits as $u)
                                        <option value="{{ $u['id'] }}">{{ $u['label'] }}</option>
                                    @endforeach
                                </select>
                            @endif

                            <div class="mt-4 grid grid-cols-2 gap-1 rounded-xl bg-white p-1 text-xs font-bold">
                                <button type="button" @click="mode = 'area'" :class="mode === 'area' ? 'bg-brand-600 text-white' : 'text-slate-600'" class="rounded-lg py-2">{{ $label('بر اساس متراژ', 'By area', 'حسب المساحة') }}</button>
                                <button type="button" @click="mode = 'amount'" :class="mode === 'amount' ? 'bg-brand-600 text-white' : 'text-slate-600'" class="rounded-lg py-2">{{ $label('بر اساس مبلغ', 'By amount', 'حسب المبلغ') }}</button>
                            </div>

                            <div class="mt-3" x-show="mode === 'area'">
                                <label class="block text-xs font-bold text-slate-600">{{ $label('متراژ موردنظر', 'Area you want', 'المساحة المطلوبة') }} ({{ $sqm }})</label>
                                <input type="text" inputmode="decimal" x-model="areaInput" autocomplete="off" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900" placeholder="0">
                            </div>
                            <div class="mt-3" x-show="mode === 'amount'" x-cloak>
                                <label class="block text-xs font-bold text-slate-600">{{ $label('مبلغ سرمایه‌گذاری', 'Investment amount', 'مبلغ الاستثمار') }} ({{ $currency }})</label>
                                <input type="text" inputmode="numeric" x-model="amountInput" autocomplete="off" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900" placeholder="0">
                            </div>

                            <p class="mt-3 text-xs font-bold text-rose-600" x-show="error" x-text="error" x-cloak></p>

                            <dl class="mt-4 space-y-2 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">{{ $label('قیمت هر متر', 'Price per m²', 'سعر المتر') }}</dt><dd class="font-black text-slate-900"><span x-text="ppm ? fmt(ppm) : '—'"></span> {{ $currency }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">{{ $label('متراژ', 'Area', 'المساحة') }}</dt><dd class="font-black text-slate-900"><span x-text="fmt(area)"></span> {{ $sqm }}</dd></div>
                                <div class="flex justify-between border-t border-brand-100 pt-2"><dt class="font-bold text-slate-700">{{ $label('مبلغ قابل پرداخت', 'Total amount', 'المبلغ الإجمالي') }}</dt><dd class="text-base font-black text-brand-800"><span x-text="fmt(amount)"></span> {{ $currency }}</dd></div>
                            </dl>

                            <form method="POST" action="{{ route('investments.store', ['locale' => $locale, 'slug' => $project->getTranslation('slug', $locale)]) }}" class="mt-5">
                                @csrf
                                <input type="hidden" name="unit_id" :value="unitId">
                                <input type="hidden" name="mode" :value="mode">
                                <input type="hidden" name="value" :value="mode === 'area' ? areaInput : amountInput">
                                <button type="submit" :disabled="!valid" :class="valid ? 'hover:bg-brand-700' : 'cursor-not-allowed opacity-50'" class="w-full rounded-xl bg-brand-600 px-5 py-3.5 text-sm font-extrabold text-white transition">
                                    {{ $label('ادامه', 'Continue', 'متابعة') }}
                                </button>
                            </form>
                            <p class="mt-3 text-xs leading-6 text-slate-500">{{ $label('پرداخت آنلاین هنوز فعال نیست. با زدن «ادامه»، درخواست شما با وضعیت «در انتظار پرداخت» ثبت می‌شود و هیچ مبلغی از شما کسر نمی‌شود.', 'Online payment is not active yet. Pressing “Continue” saves your request as “Pending payment” and nothing is charged.', 'الدفع عبر الإنترنت غير مفعّل بعد. بالضغط على «متابعة» يُسجَّل طلبك بحالة «بانتظار الدفع» ولا يُخصم أي مبلغ.') }}</p>
                        </div>
                    @else
                        <p class="mt-6 rounded-2xl bg-slate-50 p-4 text-xs leading-7 text-slate-600">
                            {{ $label('پذیرش سرمایه‌گذاری آنلاین برای این پروژه هنوز فعال نیست و پس از دریافت مجوزهای لازم اعلام می‌شود.', 'Online investment for this project is not active yet and will be announced once the required licences are obtained.', 'الاستثمار عبر الإنترنت لهذا المشروع غير مفعّل بعد وسيُعلن عنه بعد الحصول على التراخيص اللازمة.') }}
                        </p>
                    @endif

                    <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-brand-200 px-5 py-3 text-sm font-extrabold text-brand-800 transition hover:bg-brand-50">
                        {{ $label('درخواست اطلاعات بیشتر', 'Request more information', 'طلب مزيد من المعلومات') }}
                        <x-heroicon-o-arrow-left class="{{ $arrow }}" />
                    </a>
                </aside>
            </div>
        </div>
    </section>
@endsection