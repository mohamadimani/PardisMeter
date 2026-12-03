@php
    use App\Support\Locales;
    use App\Support\SiteSettings;

    $locale = app()->getLocale();
    $siteName = SiteSettings::get('site_name', config('app.name'));
    $logo = SiteSettings::get('logo');
    $alternates = ($seo ?? null)?->alternates ?? [];
    $current = url()->current();
@endphp

{{--
    Desktop is a plain flex row: nav on one side, language/CTA on the other.

    It used to be a three-column `1fr auto 1fr` grid with the wordmark centred,
    which capped the menu at a third of the bar however much room the bar had.
    Dropping the middle column hands that width back to the menu, so the items
    can breathe instead of crowding.

    The wordmark stays on mobile, where the nav collapses into the hamburger and
    it is the only thing identifying the site. On desktop the "خانه" item is the
    link home.
--}}
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-brand-600 bg-white/90 backdrop-blur">
    <div class="container-site flex h-16 items-center justify-between gap-4 lg:h-20">

        {{-- Desktop nav — first in the row, so RTL places it on the right --}}
        <nav class="hidden min-w-0 items-center gap-1 lg:flex" aria-label="{{ __('site.common.main_menu') }}">
            @foreach (optional($headerMenu)->items ?? [] as $item)
                @php $url = $item->resolveUrl($locale); $active = trim($url, '/') === trim($current, '/'); @endphp
                @if ($item->children->isNotEmpty())
                    <div x-data="{ sub: false }" class="relative" @mouseenter="sub = true" @mouseleave="sub = false">
                        <button class="flex items-center gap-1 whitespace-nowrap px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-brand-700 lg:px-4">
                            {{ $item->displayLabel($locale) }}
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="sub" x-cloak x-transition class="absolute top-full z-50 mt-1 min-w-48 border border-slate-100 bg-white p-2">
                            @foreach ($item->children as $child)
                                <a href="{{ $child->resolveUrl($locale) }}" target="{{ $child->target }}" class="block px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-brand-700">
                                    {{ $child->displayLabel($locale) }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ $url }}" target="{{ $item->target }}"
                       class="flex items-center gap-1.5 whitespace-nowrap px-3 py-2 text-sm font-medium transition hover:bg-slate-50 hover:text-brand-700 lg:px-4 {{ $active ? 'text-brand-700' : 'text-slate-600' }}">
                        {{ $item->displayLabel($locale) }}

                        {{--
                            The portfolio is the strongest thing this site has to
                            sell, so its item carries a count. A number pulls the
                            eye without reusing bold/colour, which already mean
                            "current page" here — and "12 projects" is proof of
                            volume, not just decoration.
                            Matched on link_type, so renaming the item in the
                            admin panel cannot break it.
                        --}}
                        @if ($item->link_type === 'projects' && ($projectCount ?? 0) > 0)
                            <span class="bg-brand-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">{{ $projectCount }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        {{-- Logo — mobile only; see the note above the header --}}
        <a href="{{ route('home', ['locale' => $locale]) }}" class="flex shrink-0 items-center gap-2 lg:hidden">
            @if ($logo)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logo) }}" alt="{{ $siteName }}" class="h-9 w-auto lg:h-11">
            @else
                {{-- Wordmark only. The bamboo glyph was removed; when no logo is
                     uploaded the site name stands on its own. --}}
                <span class="text-xl font-extrabold text-brand-700 lg:text-2xl">{{ $siteName }}</span>
            @endif
        </a>

        {{-- Language, CTA and the mobile toggle — last in the row, so RTL puts them left --}}
        <div class="flex shrink-0 items-center gap-2">
            {{-- Sleepy panda — shown only in the small hours, by resources/js/panda-fun.js.
                 No display class on the wrapper: one would override [hidden]. --}}
            <div data-sleepy-panda hidden class="group relative">
                <button type="button" class="sleepy-panda block h-10 w-10 focus:outline-none" aria-label="{{ __('site.fun.sleepy_label') }}">
                    <svg viewBox="0 0 200 200" class="h-full w-full overflow-visible" aria-hidden="true">
                        <circle cx="46" cy="58" r="25" fill="#1e293b"/>
                        <circle cx="154" cy="58" r="25" fill="#1e293b"/>
                        <ellipse cx="100" cy="114" rx="80" ry="70" fill="#fff" stroke="#1e293b" stroke-width="6"/>
                        <ellipse cx="68" cy="108" rx="19" ry="24" fill="#1e293b" transform="rotate(28 68 108)"/>
                        <ellipse cx="132" cy="108" rx="19" ry="24" fill="#1e293b" transform="rotate(-28 132 108)"/>
                        <g fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round">
                            <path d="M60 106 Q70 114 80 106"/>
                            <path d="M120 106 Q130 114 140 106"/>
                        </g>
                        <ellipse cx="100" cy="134" rx="11" ry="8" fill="#1e293b"/>
                        <ellipse cx="100" cy="152" rx="6" ry="4" fill="#1e293b"/>
                        <g class="sleepy-z" fill="#64748b" font-family="sans-serif" font-weight="800">
                            <text x="170" y="40" font-size="34">z</text>
                            <text x="170" y="40" font-size="34">z</text>
                            <text x="170" y="40" font-size="34">z</text>
                        </g>
                    </svg>
                </button>
                {{-- Opens towards the middle of the bar, like the language menu.
                     Anchored the other way it hung off the screen edge on phones
                     and gave the whole page a sideways scroll, even while hidden. --}}
                <span role="tooltip"
                      class="pointer-events-none absolute top-full z-50 mt-2 w-56 max-w-[calc(100vw-2rem)] border border-slate-200 bg-white px-3 py-2 text-xs leading-6 text-slate-600 opacity-0 transition group-hover:opacity-100 group-focus-within:opacity-100 {{ $dir === 'rtl' ? 'left-0' : 'right-0' }}">
                    {{ __('site.fun.sleepy') }}
                </span>
            </div>

            {{-- Language switcher --}}
            <div x-data="{ lang: false }" class="relative">
                <button @click="lang = !lang" class="flex items-center gap-1.5 border border-slate-200 px-2.5 py-1.5 text-sm font-medium text-slate-600 hover:border-brand-300">
                    <span>{{ Locales::flag($locale) }}</span>
                    <span class="hidden sm:inline">{{ Locales::name($locale) }}</span>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="lang" x-cloak @click.outside="lang = false" x-transition class="absolute {{ $dir === 'rtl' ? 'left-0' : 'right-0' }} top-full z-50 mt-1 min-w-40 border border-slate-100 bg-white p-2">
                    @foreach (Locales::enabled() as $code => $info)
                        <a href="{{ $alternates[$code] ?? route('home', ['locale' => $code]) }}"
                           class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-slate-50 {{ $code === $locale ? 'font-bold text-brand-700' : 'text-slate-600' }}">
                            <span>{{ $info['flag'] }}</span>{{ $info['name'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- CTA --}}
            @include('partials.pricing-cta', ['class' => 'btn bg-amber-500 text-white hover:bg-amber-600 hidden sm:inline-flex'])

            {{-- Mobile toggle --}}
            <button @click="open = !open" class="p-2 text-slate-600 lg:hidden" aria-label="{{ __('site.common.menu') }}">
                <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div x-show="open" x-cloak x-transition class="border-t border-slate-100 bg-white lg:hidden">
        <nav class="container-site flex flex-col gap-1 py-3" aria-label="{{ __('site.common.mobile_menu') }}">
            @foreach (optional($headerMenu)->items ?? [] as $item)
                <a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="flex items-center gap-1.5 px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ $item->displayLabel($locale) }}
                    @if ($item->link_type === 'projects' && ($projectCount ?? 0) > 0)
                        <span class="bg-brand-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">{{ $projectCount }}</span>
                    @endif
                </a>
                @foreach ($item->children as $child)
                    <a href="{{ $child->resolveUrl($locale) }}" class="px-6 py-2 text-sm text-slate-500 hover:bg-slate-50">
                        {{ $child->displayLabel($locale) }}
                    </a>
                @endforeach
            @endforeach
            @include('partials.pricing-cta', ['class' => 'btn bg-amber-500 text-white hover:bg-amber-600 mt-2'])
        </nav>
    </div>
</header>
