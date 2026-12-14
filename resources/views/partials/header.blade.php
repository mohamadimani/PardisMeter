@php
    use App\Models\Menu;
    use App\Support\Locales;
    use App\Support\LocalizedDate;
    use App\Support\SiteSettings;
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $siteName = SiteSettings::get('site_name', 'پردیس متر');
    $logoPath = SiteSettings::get('logo');
    $logoUrl = filled($logoPath) ? Storage::disk('public')->url($logoPath) : null; // no logo uploaded in the admin => show only the site name
    $headerMenu = Menu::query()->where('key', 'header')->first();
    $headerItems = $headerMenu?->rootItems()->get() ?? collect();
    $headerPhone = SiteSettings::get('contact_phone');
    $todayLabel = LocalizedDate::format(now(), $locale, 'EEEE d MMMM y', 'Asia/Tehran');
    $currentUrl = rtrim(url()->current(), '/');
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

<header x-data="{ open: false }" class="pm-header">
    <div class="container-site pm-header__inner">
        <a href="{{ route('home', ['locale' => $locale]) }}" class="pm-header__brand flex shrink-0 items-center gap-3" aria-label="{{ $siteName }}">
            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="" class="h-11 w-11 object-contain">@endif
            <span class="flex flex-col leading-none">
                <strong class="text-lg font-black tracking-tight">{{ $siteName }}</strong>
                <small class="mt-1.5 hidden text-[10px] font-bold sm:block">{{ $label('فروش و سرمایه‌گذاری ملکی', 'Property sales & investment', 'بيع العقارات والاستثمار') }}</small>
            </span>
        </a>

        <nav class="pm-nav" aria-label="{{ $label('منوی اصلی', 'Main navigation', 'القائمة الرئيسية') }}">
            @foreach ($headerItems as $item)
                @php
                    $itemUrl = $item->resolveUrl($locale);
                    $isCurrent = $itemUrl !== '#' && rtrim($itemUrl, '/') === $currentUrl;
                @endphp
                <a href="{{ $itemUrl }}" target="{{ $item->target }}" @if ($isCurrent) aria-current="page" @endif>{{ $item->displayLabel($locale) }}</a>
            @endforeach
        </nav>

        <div class="pm-header__meta">
            @if (filled($todayLabel))
                <span class="inline-flex items-center gap-2"><x-heroicon-o-calendar-days />{{ $todayLabel }}</span>
                <span class="pm-header__sep"></span>
            @endif
            @if (filled($headerPhone))
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $headerPhone) }}"><x-heroicon-o-phone /><span>{{ $label('پشتیبانی:', 'Support:', 'الدعم:') }}</span><bdi dir="ltr">{{ $headerPhone }}</bdi></a>
                <span class="pm-header__sep"></span>
            @endif
            <a href="{{ route('investor.panel', ['locale' => $locale]) }}"><x-heroicon-o-user />{{ $label('ورود / ثبت‌نام', 'Login / Register', 'تسجيل الدخول / إنشاء حساب') }}</a>
            @foreach (Locales::others($locale) as $code => $info)
                <a href="{{ route('home', ['locale' => $code]) }}" lang="{{ $code }}" class="text-[11px] font-extrabold tracking-wide opacity-70 hover:opacity-100">{{ strtoupper($code) }}</a>
            @endforeach
        </div>

        <button type="button" class="pm-header__burger" @click="open = !open" :aria-expanded="open.toString()" aria-label="{{ $label('نمایش منو', 'Open menu', 'فتح القائمة') }}">
            <svg x-show="!open" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-show="open" x-cloak viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <div x-show="open" x-cloak x-transition class="pm-mobile-menu lg:hidden">
        <nav class="container-site flex flex-col py-2" aria-label="{{ $label('منوی موبایل', 'Mobile navigation', 'قائمة الهاتف') }}">
            @foreach ($headerItems as $item)
                @php
                    $itemUrl = $item->resolveUrl($locale);
                    $isCurrent = $itemUrl !== '#' && rtrim($itemUrl, '/') === $currentUrl;
                @endphp
                <a href="{{ $itemUrl }}" target="{{ $item->target }}" class="border-b border-white/10 px-2 py-3.5 text-sm font-bold {{ $isCurrent ? '!text-[#f5c451]' : '' }}">{{ $item->displayLabel($locale) }}</a>
            @endforeach
            <div class="flex flex-wrap items-center justify-between gap-3 px-2 py-4 text-xs font-bold">
                @if (filled($headerPhone))
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $headerPhone) }}" class="inline-flex items-center gap-2"><x-heroicon-o-phone class="h-4 w-4 text-[#f5b83d]" /><bdi dir="ltr">{{ $headerPhone }}</bdi></a>
                @endif
                <a href="{{ route('investor.panel', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#f5b83d] px-4 py-2.5 font-black !text-[#14213d]"><x-heroicon-o-user class="h-4 w-4" />{{ $label('ورود / ثبت‌نام', 'Login / Register', 'تسجيل الدخول / إنشاء حساب') }}</a>
                <span class="flex items-center gap-2">
                    @foreach (Locales::others($locale) as $code => $info)
                        <a href="{{ route('home', ['locale' => $code]) }}" lang="{{ $code }}" class="rounded-md border border-white/25 px-3 py-2">{{ strtoupper($code) }}</a>
                    @endforeach
                </span>
            </div>
        </nav>
    </div>
</header>
