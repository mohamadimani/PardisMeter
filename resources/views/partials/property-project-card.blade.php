@php
    $locale = $locale ?? app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $title = $project->getTranslation('title', $locale);
    $cover = $project->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($project->cover_image) : null;
    $location = collect([$project->neighborhood, $project->city])->filter()->implode('، ');
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $progress = min(100, max(0, (int) ($project->construction_progress ?? 0)));
@endphp

<article class="property-project-card home-project-card group flex h-full flex-col overflow-hidden bg-white">
    <a href="{{ $project->getUrl($locale) }}" class="home-project-card__media">
        <div class="relative aspect-[16/9] overflow-hidden">
            @if ($cover)
                <img src="{{ $cover }}" alt="{{ $title }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.06]">
            @else
                <div class="property-image-placeholder property-image-placeholder--card flex h-full items-center justify-center">
                    <div class="relative z-10 flex h-20 w-20 items-center justify-center rounded-2xl border border-white/40 bg-white/15 text-white backdrop-blur-sm"><x-heroicon-o-building-office-2 class="h-10 w-10" /></div>
                </div>
            @endif
            <span class="absolute left-3 top-3 z-10 inline-flex items-center rounded-full bg-[#f5b83d] px-3 py-1.5 text-[11px] font-black leading-none text-[#14213d] shadow-md">
                {{ $project->propertyTypeLabel($locale) }}
            </span>
        </div>
    </a>
    <div class="home-project-card__body">
        <h3 class="home-project-card__title"><a href="{{ $project->getUrl($locale) }}">{{ $title }}</a></h3>
        @if ($location)
            <p class="home-project-card__location"><x-heroicon-o-map-pin class="h-4 w-4" />{{ $location }}@if (($project->listed_units_count ?? 0) > 0) <span class="opacity-60">·</span> {{ \App\Support\Digits::localize($project->listed_units_count) }} {{ $label('واحد', 'units', 'وحدة') }}@endif</p>
        @endif
        <div class="home-project-card__progress">
            <div class="home-project-card__progress-label">
                <span>{{ $label('پیشرفت پروژه', 'Project progress', 'تقدم المشروع') }}</span>
                <strong>{{ \App\Support\Digits::localize($progress) }}٪</strong>
            </div>
            <div class="home-project-card__progress-track"><span style="width: {{ $progress }}%"></span></div>
        </div>
        <div class="home-project-card__foot">
            <div class="home-project-card__price">
                @if ($project->isInvestmentOpen())
                    <span>{{ $label('قیمت هر مترمربع از', 'Price per m² from', 'سعر المتر المربع من') }}</span>
                    <strong>{{ \App\Support\Digits::localize(number_format($project->base_price_per_meter)) }} <small>{{ $label('تومان', 'Toman', 'تومان') }}</small></strong>
                @elseif ($project->built_area)
                    <span>{{ $label('زیربنای کل', 'Total built area', 'المساحة المبنية') }}</span>
                    <strong>{{ \App\Support\Digits::localize(number_format((float) $project->built_area)) }} <small>{{ $label('مترمربع', 'm²', 'م²') }}</small></strong>
                @else
                    <span>{{ $label('واحدهای معرفی‌شده', 'Listed units', 'الوحدات المعروضة') }}</span>
                    <strong>{{ \App\Support\Digits::localize(number_format($project->listed_units_count ?? 0)) }}</strong>
                @endif
            </div>
            <a href="{{ $project->getUrl($locale) }}" class="home-project-card__button">
                {{ $label('مشاهده جزئیات', 'View details', 'عرض التفاصيل') }}
                <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
            </a>
        </div>
    </div>
</article>
