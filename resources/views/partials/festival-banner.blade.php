@php($festivalBanner = \App\Models\Festival::forBanner())

@if ($festivalBanner)
    <a href="{{ route('festival.show', ['locale' => 'fa', 'slug' => $festivalBanner->slug]) }}"
       class="block bg-amber-400 px-4 py-2.5 text-center text-sm font-bold text-slate-950 transition hover:bg-amber-300"
       aria-label="{{ $festivalBanner->banner_text ?: $festivalBanner->title }}">
        {{ $festivalBanner->banner_text ?: $festivalBanner->title }}
        @if ($price = $festivalBanner->lowestPrice())
            <span class="mx-1 font-normal">— از {{ number_format($price) }} تومان</span>
        @endif
        <span class="mx-1 underline underline-offset-4">مشاهده پیشنهاد</span>
    </a>
@endif
