{{--
    Pagination for the public site (article lists). Replaces Laravel's
    Tailwind view, which on this site showed its mobile and desktop rows at the
    same time, in English ("Showing 1 to 9 of 17 results"), with arrows
    pointing the wrong way in RTL.

    One centred row: previous · page numbers · next, then «صفحه‌ی ۱ از ۲».
    Usage: {{ $articles->links('partials.pagination') }}
--}}
@php
    $locale = app()->getLocale();
    $rtl = \App\Support\Locales::direction($locale) === 'rtl';
    $num = fn ($n) => \App\Support\Digits::localize($n);
    // In RTL "previous" points right and "next" points left.
    $prevPath = $rtl ? 'M9 5l7 7-7 7' : 'M15 19l-7-7 7-7';
    $nextPath = $rtl ? 'M15 19l-7-7 7-7' : 'M9 5l7 7-7 7';
    $box = 'inline-flex h-11 min-w-[2.75rem] items-center justify-center border px-3 text-sm font-bold transition';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('site.common.pagination') }}" class="flex flex-col items-center gap-3">
        <div class="flex flex-wrap items-center justify-center gap-2">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="{{ $box }} gap-1.5 border-slate-200 bg-white text-slate-300" aria-disabled="true">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $prevPath }}"/></svg>
                    <span class="hidden sm:inline">{{ __('site.common.prev_page') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="{{ $box }} gap-1.5 border-slate-200 bg-white text-slate-700 hover:border-brand-500 hover:text-brand-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $prevPath }}"/></svg>
                    <span class="hidden sm:inline">{{ __('site.common.prev_page') }}</span>
                </a>
            @endif

            {{-- Page numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $box }} border-transparent text-slate-400">…</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="{{ $box }} border-brand-600 bg-brand-600 text-white">{{ $num($page) }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="{{ __('site.common.go_to_page', ['page' => $page]) }}"
                               class="{{ $box }} border-slate-200 bg-white text-slate-700 hover:border-brand-500 hover:text-brand-700">{{ $num($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="{{ $box }} gap-1.5 border-slate-200 bg-white text-slate-700 hover:border-brand-500 hover:text-brand-700">
                    <span class="hidden sm:inline">{{ __('site.common.next_page') }}</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $nextPath }}"/></svg>
                </a>
            @else
                <span class="{{ $box }} gap-1.5 border-slate-200 bg-white text-slate-300" aria-disabled="true">
                    <span class="hidden sm:inline">{{ __('site.common.next_page') }}</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $nextPath }}"/></svg>
                </span>
            @endif
        </div>

        <p class="text-xs text-slate-400">
            {{ __('site.common.page_of', ['page' => $num($paginator->currentPage()), 'last' => $num($paginator->lastPage())]) }}
        </p>
    </nav>
@endif
