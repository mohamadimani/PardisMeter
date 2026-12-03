@php
    use App\Support\SiteSettings;
    $locale = app()->getLocale();
    $siteName = SiteSettings::get('site_name', config('app.name'));
    // Head office first, then each representative: address, then phone (App\Support\Offices).
    // No email: the column was crowded once a second office was added.
    $offices = \App\Support\Offices::all();
    $hours = SiteSettings::get('working_hours');
    $copyright = SiteSettings::get('copyright_text');
    $enamadCode = SiteSettings::get('enamad_code');
@endphp

{{--
    No top margin. It dated from when the last block on the home page was a
    card floating on a light background; now that block is a full-bleed brand
    section, so the margin left a 64px strip of body colour between two solid
    surfaces and read as a gap someone forgot to fill. Every page already ends
    in a padded section, so the footer can meet it directly.
--}}
<footer class="relative bg-slate-900 text-slate-300">
    {{-- A panda that peeks over the footer's edge once the visitor reaches the
         end of the page (resources/js/panda-fun.js). It sits on the start side,
         away from the floating phone button. --}}
    <div data-footer-panda class="footer-panda pointer-events-none absolute bottom-full start-6 flex items-end gap-2 sm:start-12" aria-hidden="true">
        <div class="h-16 w-20 overflow-hidden">
            <svg viewBox="0 0 200 160" class="footer-panda-body h-full w-full">
                <circle cx="46" cy="50" r="25" fill="#1e293b"/>
                <circle cx="154" cy="50" r="25" fill="#1e293b"/>
                <ellipse cx="100" cy="112" rx="80" ry="72" fill="#fff" stroke="#1e293b" stroke-width="5"/>
                <ellipse cx="68" cy="104" rx="19" ry="25" fill="#1e293b" transform="rotate(28 68 104)"/>
                <ellipse cx="132" cy="104" rx="19" ry="25" fill="#1e293b" transform="rotate(-28 132 104)"/>
                <circle cx="70" cy="102" r="9" fill="#fff"/>
                <circle cx="130" cy="102" r="9" fill="#fff"/>
                <circle cx="71" cy="104" r="5" fill="#0f172a"/>
                <circle cx="131" cy="104" r="5" fill="#0f172a"/>
                <ellipse cx="100" cy="132" rx="10" ry="7" fill="#1e293b"/>
                {{-- Seasonal outfit, switched on by resources/js/occasions.js --}}
                <g class="occ-yalda">
                    <path d="M26 146 Q100 166 174 146 L176 160 Q100 182 24 160 Z" fill="#b91c1c"/>
                    <path d="M40 152 L44 166 M70 158 L72 172 M100 160 L100 175 M130 158 L128 172 M160 152 L156 166" stroke="#fecaca" stroke-width="4"/>
                </g>
                <g class="occ-nowruz">
                    <circle cx="160" cy="26" r="9" fill="#f9a8d4"/>
                    <circle cx="172" cy="36" r="9" fill="#f9a8d4"/>
                    <circle cx="166" cy="50" r="9" fill="#f9a8d4"/>
                    <circle cx="151" cy="48" r="9" fill="#f9a8d4"/>
                    <circle cx="148" cy="34" r="9" fill="#f9a8d4"/>
                    <circle cx="160" cy="38" r="6" fill="#facc15"/>
                </g>
                {{-- Paws on the footer's edge, one of them waving --}}
                <ellipse cx="52" cy="152" rx="20" ry="14" fill="#1e293b"/>
                <ellipse class="footer-panda-paw" cx="150" cy="140" rx="17" ry="13" fill="#1e293b"/>
            </svg>
        </div>
        <span class="footer-panda-bubble mb-10 whitespace-nowrap border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700">
            {{ __('site.fun.footer_peek') }}
        </span>
    </div>

    <div class="container-site grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">

        {{-- About --}}
        <div class="lg:col-span-1">
            {{-- Five quick clicks here turn on panda mode (resources/js/panda-mode.js) --}}
            <h2 data-panda-mode class="mb-3 select-none text-lg font-extrabold text-white">{{ $siteName }}</h2>
            @if ($about = SiteSettings::get('footer_about'))
                <p class="text-sm leading-7 text-slate-400">{{ $about }}</p>
            @endif

            @if ($socialLinks->isNotEmpty())
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach ($socialLinks as $social)
                        <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer"
                           title="{{ $social->displayLabel() }}"
                           class="flex h-9 w-9 items-center justify-center bg-slate-800 text-slate-300 transition hover:bg-brand-600 hover:text-white">
                            @include('partials.social-icon', ['platform' => $social->platform, 'socialLink' => $social])
                        </a>
                    @endforeach
                </div>
            @endif

            @if (filled($enamadCode))
                <div class="mt-5 flex items-center justify-start [&_img]:max-h-24 [&_img]:w-auto">
                    {!! $enamadCode !!}
                </div>
            @endif
        </div>

        {{-- Quick links --}}
        <div>
            <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-white">{{ __('site.footer.quick_access') }}</h3>
            <ul class="space-y-2.5 text-sm">
                @foreach (optional($footerMenu)->items ?? [] as $item)
                    <li>
                        <a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="text-slate-400 transition hover:text-white">
                            {{ $item->displayLabel($locale) }}
                        </a>
                    </li>
                @endforeach
                @if (! $footerMenu || $footerMenu->items->isEmpty())
                    <li><a href="{{ route('home', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ __('site.nav.home') }}</a></li>
                    <li><a href="{{ route('articles.index', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ __('site.nav.articles') }}</a></li>
                    <li><a href="{{ route('contact', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ __('site.nav.contact') }}</a></li>
                @endif
                {{-- Always listed, whatever the panel's footer menu holds: the
                     installable app's page (AppController). --}}
                <li><a href="{{ route('app', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ __('site.app.footer_link') }}</a></li>
            </ul>
        </div>

        {{-- Contact --}}
        <div class="lg:col-span-2">
            <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-white">{{ __('site.footer.contact_info') }}</h3>
            <ul class="space-y-3 text-sm text-slate-400">
                @foreach ($offices as $office)
                    @if ($office['address'])
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
                            <span>@if (count($offices) > 1)<span class="block font-semibold text-slate-300">{{ $office['label'] }}</span>@endif{{ $office['address'] }}</span>
                        </li>
                    @endif
                    @foreach ($office['phones'] as $number)
                        <li class="flex items-center gap-2">
                            <span class="text-brand-400">@include('partials.social-icon', ['platform' => 'phone'])</span>
                            <a href="tel:{{ \App\Support\Phone::tel($number) }}" dir="ltr" class="hover:text-white">{{ $number }}</a>
                        </li>
                    @endforeach
                @endforeach
                @if ($hours)
                    <li class="flex items-center gap-2">
                        <svg class="h-5 w-5 text-brand-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                        <span>{{ $hours }}</span>
                    </li>
                @endif
            </ul>
        </div>
    </div>

    <div class="border-t border-slate-800">
        <div class="container-site flex flex-col items-center justify-between gap-2 py-5 text-sm text-slate-500 sm:flex-row">
            <p>{{ $copyright ?: '© ' . date('Y') . ' ' . $siteName . '. ' . __('site.footer.rights') }}</p>
            <p>{{ __('site.footer.designed') }}</p>
        </div>
    </div>
</footer>
