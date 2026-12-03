@php
    $tbLocale = app()->getLocale();
    $tbCurrent = trim(url()->current(), '/');

    // [label, route, icon path]
    $tbTabs = [
        [__('site.app.tab_home'), route('app', ['locale' => $tbLocale]), 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        [__('site.app.tab_projects'), route('projects.index', ['locale' => $tbLocale]), 'M4 6a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm9 0a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2V6zM4 15a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H6a2 2 0 01-2-2v-3zm9 0a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2v-3z'],
        [__('site.app.tab_pricing'), route('pricing', ['locale' => $tbLocale]), 'M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
        [__('site.app.tab_quote'), route('quote', ['locale' => $tbLocale]), 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        [__('site.app.tab_contact'), route('contact', ['locale' => $tbLocale]), 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z'],
    ];
@endphp

{{-- Bottom tab bar, shown only inside the installed app (html.is-app, set in
     the layout head). In a normal browser tab it stays display:none. --}}
<nav class="app-tabbar print:hidden" aria-label="{{ __('site.app.title') }}">
    @foreach ($tbTabs as [$label, $url, $icon])
        @php $active = trim($url, '/') === $tbCurrent; @endphp
        <a href="{{ $url }}" @if ($active) aria-current="page" @endif
           class="flex flex-1 flex-col items-center justify-center gap-1 text-[11px] font-medium {{ $active ? 'text-brand-700' : 'text-slate-500' }}">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
            {{ $label }}
        </a>
    @endforeach
</nav>
