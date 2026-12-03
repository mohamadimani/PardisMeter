@php
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();
    $img = $article->featured_image ? Storage::disk('public')->url($article->featured_image) : null;
    $alt = $article->getTranslation('featured_image_alt', $locale, false) ?: $article->getTranslation('title', $locale);
    $url = $article->getUrl($locale);
@endphp
<article class="card group flex flex-col overflow-hidden transition">
    <a href="{{ $url }}" class="relative block aspect-[16/10] overflow-hidden bg-slate-100">
        @if ($img)
            <img src="{{ $img }}" alt="{{ $alt }}" loading="lazy"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex h-full w-full items-center justify-center text-slate-300">
                <svg class="h-14 w-14" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.5-4.5a2 2 0 012.8 0L16 16m-2-2l1.5-1.5a2 2 0 012.8 0L21 15M4 6h16a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V7a1 1 0 011-1z"/></svg>
            </div>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        {{-- With a single category every card carried the same "مقالات" tag,
             which says nothing; it shows once there is a choice to tell apart. --}}
        @if ($article->category && once(fn () => \App\Models\Category::count()) > 1)
            <a href="{{ $article->category->getUrl($locale) }}" class="mb-2 inline-flex w-fit bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                {{ $article->category->getTranslation('name', $locale) }}
            </a>
        @endif
        <h3 class="mb-2 text-lg font-bold leading-7 text-slate-900">
            <a href="{{ $url }}" class="transition hover:text-brand-700">{{ $article->getTranslation('title', $locale) }}</a>
        </h3>
        <p class="mb-4 line-clamp-2 flex-1 text-sm leading-7 text-slate-500">
            {{ $article->excerptOrTrimmedBody(24) }}
        </p>
        <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-400">
            <span>{{ \App\Support\LocalizedDate::format($article->published_at) }}</span>
            @if ($article->reading_time)
                <span>{{ __('site.articles.reading_time', ['min' => \App\Support\Digits::localize($article->reading_time)]) }}</span>
            @endif
        </div>
    </div>
</article>
