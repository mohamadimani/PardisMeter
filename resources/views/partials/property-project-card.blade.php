@php
    $locale = $locale ?? app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $title = $project->getTranslation('title', $locale);
    $cover = $project->cover_image
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($project->cover_image)
        : null;
    $location = collect([$project->neighborhood, $project->city])->filter()->implode('، ');
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $investBadgeClass = [
        'open' => 'bg-emerald-600 text-white',
        'coming_soon' => 'bg-amber-500 text-white',
        'closed' => 'bg-brand-800 text-brand-100',
    ][$project->investment_status] ?? 'bg-slate-500/90 text-white';
@endphp

<article class="property-project-card group flex h-full flex-col overflow-hidden bg-white">
    <a href="{{ $project->getUrl($locale) }}" class="block">
        <div class="property-project-card__media relative aspect-[16/10] overflow-hidden">
            @if ($cover)
                <img src="{{ $cover }}" alt="{{ $title }}" loading="lazy"
                     class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.04]">
            @else
                <div class="property-image-placeholder property-image-placeholder--card flex h-full items-center justify-center">
                    <div class="relative z-10 flex h-24 w-24 items-center justify-center border border-white/40 bg-white/15 text-white backdrop-blur-sm">
                        <x-heroicon-o-building-office-2 class="h-12 w-12" />
                    </div>
                </div>
            @endif

            <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-slate-950/45 to-transparent"></div>
            <span class="absolute right-4 top-4 rounded-full px-3 py-1.5 text-xs font-bold shadow-sm {{ $investBadgeClass }}">
                {{ $project->investmentStatusLabel($locale) }}
            </span>
            @if ($project->is_featured)
                <div class="pointer-events-none absolute left-0 top-0 h-32 w-32 overflow-hidden" aria-label="{{ $label('پیشنهاد ویژه', 'Featured', 'مميز') }}">
                    <span class="absolute left-[-2.65rem] top-6 flex w-40 -rotate-45 items-center justify-center bg-rose-600 px-2 py-2 text-[11px] font-black tracking-wide text-white shadow-lg ring-1 ring-white/25">
                        {{ $label('پیشنهاد ویژه', 'Featured', 'مميز') }}
                    </span>
                </div>
            @endif
        </div>
    </a>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
            @if ($location)
                <span class="inline-flex items-center gap-1.5">
                    <x-heroicon-o-map-pin class="h-4 w-4 text-brand-700" />
                    {{ $location }}
                </span>
            @endif
            <span class="inline-flex items-center gap-1">
                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">{{ $project->propertyTypeLabel($locale) }}</span>
                {{ $project->statusLabel($locale) }}
            </span>
        </div>

        <h3 class="mt-3 text-lg font-black leading-7 text-slate-900 transition group-hover:text-brand-800">
            <a href="{{ $project->getUrl($locale) }}">{{ $title }}</a>
        </h3>

        @if ($description = $project->getTranslation('short_description', $locale, false))
            <p class="mt-2 line-clamp-2 text-sm leading-7 text-slate-600">{{ $description }}</p>
        @endif

        <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm">
            @if ($project->isInvestmentOpen())
                <div>
                    <span class="block text-xs text-slate-400">{{ $label('قیمت هر متر', 'Per m²', 'سعر المتر') }}</span>
                    <strong class="mt-1 block font-extrabold text-emerald-700">{{ number_format($project->base_price_per_meter) }} {{ $label('تومان', 'Toman', 'تومان') }}</strong>
                </div>
            @elseif ($project->built_area)
                <div>
                    <span class="block text-xs text-slate-400">{{ $label('زیربنای کل', 'Built area', 'المساحة المبنية') }}</span>
                    <strong class="mt-1 block font-extrabold text-slate-800">{{ number_format((float) $project->built_area) }} {{ $label('مترمربع', 'm²', 'م²') }}</strong>
                </div>
            @endif
            <div>
                <span class="block text-xs text-slate-400">{{ $label('واحدهای معرفی‌شده', 'Listed units', 'الوحدات المعروضة') }}</span>
                <strong class="mt-1 block font-extrabold text-slate-800">{{ number_format($project->listed_units_count ?? 0) }}</strong>
            </div>
        </div>

        <a href="{{ $project->getUrl($locale) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-extrabold text-brand-800">
            {{ $label('مشاهده جزئیات پروژه', 'Explore project', 'عرض تفاصيل المشروع') }}
            <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
        </a>
    </div>
</article>
