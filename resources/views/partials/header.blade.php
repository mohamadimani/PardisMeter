@php
    use App\Models\Menu;
    use App\Support\Locales;
    use App\Support\SiteSettings;
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $siteName = SiteSettings::get('site_name', 'پردیس متر');
    $logoPath = SiteSettings::get('logo');
    $logoUrl = filled($logoPath) ? Storage::disk('public')->url($logoPath) : null;
    $headerMenu = Menu::query()->where('key', 'header')->first();
    $headerItems = $headerMenu?->rootItems()->get() ?? collect();
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

<header x-data="{ open: false }" class="site-header sticky top-0 z-40 border-b border-[#E8D5BD] bg-[#FFF8EF]/95 backdrop-blur-xl">
    <div class="container-site flex min-h-[76px] items-center justify-between gap-5 py-3">
        <a href="{{ route('home', ['locale' => $locale]) }}" class="flex shrink-0 items-center gap-3" aria-label="{{ $siteName }}">
            @if (filled($logoUrl))
                <img src="{{ $logoUrl }}" alt="" class="h-11 w-11 object-contain">
            @endif
            <span class="flex flex-col">
                <strong class="text-lg font-black leading-6 tracking-tight text-slate-950">{{ $siteName }}</strong>
                <span class="mt-0.5 text-[10px] font-semibold tracking-wide text-slate-400">{{ $label('معرفی پروژه‌های ملکی', 'PROPERTY PROJECTS', 'المشاريع العقارية') }}</span>
            </span>
        </a>
        <nav class="hidden items-center gap-0.5 lg:flex" aria-label="{{ $label('منوی اصلی', 'Main navigation', 'القائمة الرئيسية') }}">
            @foreach ($headerItems as $item)
                <a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="site-nav-link px-2 py-3 text-sm font-bold text-slate-600 transition hover:text-brand-700">{{ $item->displayLabel($locale) }}</a>
            @endforeach
        </nav>
        <div class="hidden items-center gap-2 xl:flex">
            <div class="flex items-center gap-1 border-e border-slate-200 pe-3">
                @foreach (Locales::others($locale) as $code => $info)
                    <a href="{{ route('home', ['locale' => $code]) }}" class="px-2 py-2 text-[11px] font-extrabold tracking-wide text-slate-400 transition hover:text-brand-700" lang="{{ $code }}">{{ strtoupper($code) }}</a>
                @endforeach
            </div>
            <a href="{{ route('investor.panel', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg border border-brand-200 px-4 py-3 text-sm font-extrabold text-brand-700 transition hover:bg-brand-50">
                {{ $label('ورود / ثبت‌نام', 'Login / Register', 'تسجيل الدخول / إنشاء حساب') }}
            </a>
            <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-3 text-sm font-extrabold text-white shadow-sm shadow-brand-600/20 transition hover:bg-brand-700">
                {{ $label('مشاهده پروژه‌ها', 'Explore projects', 'استكشف المشاريع') }}
                <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
            </a>
        </div>
        <button type="button" class="flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:border-brand-300 hover:text-brand-700 lg:hidden"
                @click="open = !open" :aria-expanded="open.toString()" aria-label="{{ $label('نمایش منو', 'Open menu', 'فتح القائمة') }}">
            <svg x-show="!open" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-show="open" x-cloak viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <div x-show="open" x-cloak x-transition class="border-t border-slate-100 bg-white shadow-lg shadow-slate-900/5 lg:hidden">
        <nav class="container-site flex flex-col py-3" aria-label="{{ $label('منوی موبایل', 'Mobile navigation', 'قائمة الهاتف') }}">
            @foreach ($headerItems as $item)
                <a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="border-b border-slate-100 px-2 py-3.5 text-sm font-bold text-slate-700 transition hover:text-brand-700">{{ $item->displayLabel($locale) }}</a>
            @endforeach
            <div class="flex items-center justify-between gap-3 px-2 pt-4">
                <a href="{{ route('investor.panel', ['locale' => $locale]) }}" class="rounded-md border border-brand-200 px-3 py-2 text-xs font-extrabold text-brand-700">{{ $label('ورود / ثبت‌نام', 'Login / Register', 'تسجيل الدخول / إنشاء حساب') }}</a>
                <div class="flex items-center gap-2">
                    @foreach (Locales::others($locale) as $code => $info)
                        <a href="{{ route('home', ['locale' => $code]) }}" class="rounded-md border border-slate-200 px-3 py-2 text-xs font-extrabold text-slate-500">{{ strtoupper($code) }}</a>
                    @endforeach
                </div>
                <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="rounded-lg bg-brand-600 px-4 py-3 text-sm font-extrabold text-white">{{ $label('مشاهده پروژه‌ها', 'Explore projects', 'استكشف المشاريع') }}</a>
            </div>
        </nav>
    </div>
</header>
