@php
    use App\\Models\\Menu;
    use App\\Models\\SocialLink;
    use App\\Support\\SiteSettings;
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $siteName = SiteSettings::get('site_name', 'پردیس متر');
    $logoPath = SiteSettings::get('logo');
    $logoUrl = filled($logoPath) ? Storage::disk('public')->url($logoPath) : asset('images/pardis-meter-mark.svg');
    $footerMenu = Menu::query()->where('key', 'footer')->first();
    $footerItems = $footerMenu?->rootItems()->get() ?? collect();
    $socialLinks = SocialLink::query()->active()->orderBy('sort_order')->get();
    $phone = SiteSettings::get('contact_phone');
    $address = SiteSettings::get('contact_address');
    $copyright = SiteSettings::get('copyright_text') ?: ('© ' . date('Y') . ' ' . $siteName);
@endphp

<footer class="border-t border-slate-800 bg-slate-950 text-slate-300">
    <div class="container-site grid gap-10 py-12 md:grid-cols-3">
        <div>
            <div class="flex items-center gap-3">
                <img src="{{ $logoUrl }}" alt="" class="h-10 w-10">
                <span class="text-lg font-black text-white">{{ $siteName }}</span>
            </div>
            <p class="mt-5 max-w-sm text-sm leading-7 text-slate-400">
                {{ SiteSettings::get('footer_about') ?: ($locale === 'fa' ? 'معرفی و پیگیری فرصت‌های سرمایه‌گذاری ملکی.' : 'Explore and follow real estate investment opportunities.') }}
            </p>
        </div>

        <div>
            <h2 class="text-sm font-bold text-white">{{ $locale === 'fa' ? 'دسترسی سریع' : 'Quick links' }}</h2>
            <ul class="mt-5 space-y-3 text-sm">
                @foreach ($footerItems as $item)
                    <li><a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="text-slate-400 transition hover:text-white">{{ $item->displayLabel($locale) }}</a></li>
                @endforeach
                @if ($footerItems->isEmpty())
                    <li><a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-white">{{ $locale === 'fa' ? 'صفحه اصلی' : 'Home' }}</a></li>
                    <li><a href="{{ route('projects.index', ['locale' => $locale]) }}" class="hover:text-white">{{ $locale === 'fa' ? 'فرصت‌ها' : 'Opportunities' }}</a></li>
                    <li><a href="{{ route('contact', ['locale' => $locale]) }}" class="hover:text-white">{{ $locale === 'fa' ? 'تماس' : 'Contact' }}</a></li>
                @endif
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-bold text-white">{{ $locale === 'fa' ? 'راه‌های ارتباطی' : 'Contact' }}</h2>
            <div class="mt-5 space-y-3 text-sm text-slate-400">
                @if (filled($phone))
                    <p dir="ltr" class="text-start">{{ $phone }}</p>
                @endif
                @if (filled($address))
                    <p>{{ $address }}</p>
                @endif
                @if ($socialLinks->isNotEmpty())
                    <div class="flex flex-wrap gap-4 pt-2">
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" class="hover:text-white">{{ $social->displayLabel() }}</a>
                        @endforeach
                    </div>
                @endif
                @if (blank($phone) && blank($address) && $socialLinks->isEmpty())
                    <p>{{ $locale === 'fa' ? 'اطلاعات تماس پس از تکمیل در این بخش درج می‌شود.' : 'Contact information will be added here when available.' }}</p>
                @endif
            </div>
        </div>
    </div>
    <div class="border-t border-slate-800 py-5">
        <div class="container-site text-xs text-slate-500">{{ $copyright }}</div>
    </div>
</footer>
