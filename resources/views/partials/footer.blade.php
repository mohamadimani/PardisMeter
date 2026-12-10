@php
    use App\Models\Menu;
    use App\Models\SocialLink;
    use App\Support\SiteSettings;
    use Illuminate\Support\Facades\Storage;

    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $siteName = SiteSettings::get('site_name', 'پردیس متر');
    $logoPath = SiteSettings::get('logo');
    $logoUrl = filled($logoPath) ? Storage::disk('public')->url($logoPath) : asset('images/pardis-meter-mark.svg');
    $footerMenu = Menu::query()->where('key', 'footer')->first();
    $footerItems = $footerMenu?->rootItems()->get() ?? collect();
    $socialLinks = SocialLink::query()->active()->orderBy('sort_order')->get();
    $phone = SiteSettings::get('contact_phone');
    $email = SiteSettings::get('contact_email');
    $address = SiteSettings::get('contact_address');
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

<footer class="site-footer !bg-[#0B132B] border-t border-[#3A506B] text-[#F4D6B0]" style="background-color:#0B132B !important; color:#F4D6B0;">
    <style>.site-footer__columns{display:grid;grid-template-columns:minmax(0,1fr);gap:2.5rem}@media(min-width:768px){.site-footer__columns{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:2.5rem}}</style>
    <div class="container-site site-footer__columns py-14 lg:gap-16 lg:py-16">
        <div>
            <h2 class="mb-5 text-sm font-extrabold text-white">{{ $label('درباره ما', 'About us', 'من نحن') }}</h2>
            <a href="{{ route('home', ['locale' => $locale]) }}" class="inline-flex items-center gap-3">
                <img src="{{ $logoUrl }}" alt="" class="h-12 w-12 object-contain">
                <span class="text-xl font-black text-white">{{ $siteName }}</span>
            </a>
            <p class="mt-5 max-w-md text-sm leading-8 text-slate-400">
                {{ SiteSettings::get('footer_about') ?: $label('معرفی و بررسی پروژه‌های ملکی با دسترسی روشن به مشخصات ساختمان‌ها و واحدهای معرفی‌شده.', 'Explore property projects with clear access to building and unit information.', 'استكشف المشاريع العقارية مع وصول واضح إلى معلومات المباني والوحدات المعروضة.') }}
            </p>
        </div>
        <div>
            <h2 class="text-sm font-extrabold text-white">{{ $label('دسترسی سریع', 'Quick links', 'روابط سريعة') }}</h2>
            <ul class="mt-5 space-y-3 text-sm">
                @forelse ($footerItems as $item)
                    <li><a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}" class="text-slate-400 transition hover:text-white">{{ $item->displayLabel($locale) }}</a></li>
                @empty
                    <li><a href="{{ route('home', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ $label('صفحه اصلی', 'Home', 'الرئيسية') }}</a></li>
                    <li><a href="{{ route('projects.index', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ $label('پروژه‌های ملکی', 'Property projects', 'المشاريع العقارية') }}</a></li>
                    <li><a href="{{ route('contact', ['locale' => $locale]) }}" class="text-slate-400 hover:text-white">{{ $label('تماس با ما', 'Contact us', 'اتصل بنا') }}</a></li>
                @endforelse
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-extrabold text-white">{{ $label('ارتباط با پردیس متر', 'Contact Pardis Meter', 'تواصل مع پردیس متر') }}</h2>
            <div class="mt-5 space-y-4 text-sm text-slate-400">
                @if (filled($phone)) <p class="flex items-center gap-3" dir="ltr"><x-heroicon-o-phone class="h-4 w-4 text-brand-300" /><span>{{ $phone }}</span></p> @endif
                @if (filled($email)) <p class="flex items-center gap-3" dir="ltr"><x-heroicon-o-envelope class="h-4 w-4 text-brand-300" /><span>{{ $email }}</span></p> @endif
                @if (filled($address)) <p class="flex items-start gap-3"><x-heroicon-o-map-pin class="mt-1 h-4 w-4 shrink-0 text-brand-300" /><span>{{ $address }}</span></p> @endif
                @if ($socialLinks->isNotEmpty())
                    <div class="flex flex-wrap gap-4 pt-2">
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-slate-400 transition hover:text-white">{{ $social->displayLabel() }}</a>
                        @endforeach
                    </div>
                @endif
                @if (blank($phone) && blank($email) && blank($address) && $socialLinks->isEmpty())
                    <p>{{ $label('اطلاعات تماس پس از تکمیل در این بخش درج می‌شود.', 'Contact information will be added here when available.', 'ستضاف معلومات التواصل هنا عند توفرها.') }}</p>
                @endif
            </div>
        </div>
    </div>
    <div class="border-t border-white/10 py-5">
        <div class="container-site flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
            <span>طراحی شده با عشق ❤️ در <a href="https://bamboweb.ir/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#F4D6B0] transition hover:text-white">بامبو وب</a></span>
            <span>{{ $label('معرفی پروژه‌های ملکی', 'Property project catalogue', 'دليل المشاريع العقارية') }}</span>
        </div>
    </div>
</footer>
