@php
    use App\\Models\\Menu;
    use App\\Support\\Locales;
    use App\\Support\\SiteSettings;
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $siteName = SiteSettings::get('site_name', 'پردیس متر');
    $logoPath = SiteSettings::get('logo');
    $logoUrl = filled($logoPath) ? Storage::disk('public')->url($logoPath) : asset('images/pardis-meter-mark.svg');
    $headerMenu = Menu::query()->where('key', 'header')->first();
    $headerItems = $headerMenu?->rootItems()->get() ?? collect();
@endphp

<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="container-site flex min-h-20 items-center justify-between gap-6 py-3">
        <a href="{{ route('home', ['locale' => $locale]) }}" class="flex shrink-0 items-center gap-3" aria-label="{{ $siteName }}">
            <img src="{{ $logoUrl }}" alt="" class="h-10 w-10">
            <span class="text-xl font-black tracking-tight text-slate-900">{{ $siteName }}</span>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="{{ $locale === 'fa' ? 'منوی اصلی' : 'Main navigation' }}">
            @foreach ($headerItems as $item)
                <a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}"
                   class="px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-teal-50 hover:text-teal-800">
                    {{ $item->displayLabel($locale) }}
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            @foreach (Locales::others($locale) as $code => $info)
                <a href="{{ route('home', ['locale' => $code]) }}"
                   class="border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-500 hover:border-teal-600 hover:text-teal-800">
                    {{ strtoupper($code) }}
                </a>
            @endforeach
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="btn-primary ms-2 px-4 py-2.5 text-sm">
                {{ $locale === 'fa' ? 'ارتباط با ما' : 'Contact' }}
            </a>
        </div>

        <button type="button" class="flex h-11 w-11 items-center justify-center border border-slate-200 text-slate-700 lg:hidden"
                @click="open = !open" :aria-expanded="open.toString()" aria-label="{{ $locale === 'fa' ? 'نمایش منو' : 'Open menu' }}">
            <svg x-show="!open" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-show="open" x-cloak viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <div x-show="open" x-cloak x-transition class="border-t border-slate-200 bg-white lg:hidden">
        <nav class="container-site flex flex-col py-3" aria-label="{{ $locale === 'fa' ? 'منوی موبایل' : 'Mobile navigation' }}">
            @foreach ($headerItems as $item)
                <a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="border-b border-slate-100 px-2 py-3 text-sm font-semibold text-slate-700">
                    {{ $item->displayLabel($locale) }}
                </a>
            @endforeach
            <div class="flex flex-wrap items-center gap-2 px-2 pt-4">
                @foreach (Locales::others($locale) as $code => $info)
                    <a href="{{ route('home', ['locale' => $code]) }}" class="border border-slate-200 px-3 py-2 text-xs font-bold">{{ strtoupper($code) }}</a>
                @endforeach
                <a href="{{ route('contact', ['locale' => $locale]) }}" class="btn-primary px-4 py-2 text-sm">{{ $locale === 'fa' ? 'ارتباط با ما' : 'Contact' }}</a>
            </div>
        </nav>
    </div>
</header>
