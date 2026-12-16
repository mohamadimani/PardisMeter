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
    $logoUrl = filled($logoPath) ? Storage::disk('public')->url($logoPath) : null; // no logo uploaded in the admin => show only the site name
    $footerMenu = Menu::query()->where('key', 'footer')->first();
    $footerItems = $footerMenu?->rootItems()->get() ?? collect();
    $socialLinks = SocialLink::query()->active()->orderBy('sort_order')->get();
    $phone = SiteSettings::get('contact_phone');
    $email = SiteSettings::get('contact_email');
    $address = SiteSettings::get('contact_address');
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

<footer class="pm-footer">
    <div class="container-site grid grid-cols-1 gap-10 py-14 md:grid-cols-2 lg:grid-cols-[1.35fr_1fr_1fr_1fr] lg:gap-12">
        {{-- Brand + contact details (only what is filled in the admin settings) --}}
        <div>
            <h2 class="mb-5">{{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}</h2>
            <a href="{{ route('home', ['locale' => $locale]) }}" class="inline-flex items-center gap-3">
                @if ($logoUrl)<img src="{{ $logoUrl }}" alt="" class="h-12 w-12 object-contain">@endif
                <span class="text-xl font-black text-white">{{ $siteName }}</span>
            </a>
            <div class="mt-5 space-y-3.5 text-sm">
                @if (filled($address)) <p class="flex items-start gap-3"><x-heroicon-o-map-pin class="mt-1 h-4 w-4 shrink-0 text-[#f5b83d]" /><span>{{ $address }}</span></p> @endif
                @if (filled($phone)) <p class="flex items-center gap-3"><x-heroicon-o-phone class="h-4 w-4 shrink-0 text-[#f5b83d]" /><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a></p> @endif
                @if (filled($email)) <p class="flex items-center gap-3"><x-heroicon-o-envelope class="h-4 w-4 shrink-0 text-[#f5b83d]" /><a href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a></p> @endif
                @if (blank($address) && blank($phone) && blank($email))
                    <p class="text-white/60">{{ $label('اطلاعات تماس پس از تکمیل در این بخش درج می‌شود.', 'Contact information will be added here when available.', 'ستضاف معلومات التواصل هنا عند توفرها.') }}</p>
                @endif
            </div>
            {{-- معرفی کوتاه فوتر فعلاً طبق درخواست مخفی است؛ در صورت نیاز همین متن را از کامنت خارج کنید.
            <p class="mt-5 max-w-sm text-xs leading-7 text-white/60">
                {{ SiteSettings::get('footer_about') ?: $label('معرفی و بررسی پروژه‌های ملکی با دسترسی روشن به مشخصات ساختمان‌ها و واحدهای معرفی‌شده.', 'Explore property projects with clear access to building and unit information.', 'استكشف المشاريع العقارية مع وصول واضح إلى معلومات المباني والوحدات المعروضة.') }}
            </p>
            --}}
        </div>

        {{-- Services: real pages of the site --}}
        <div>
            <h2 class="mb-5">{{ $label('خدمات ما', 'Our services', 'خدماتنا') }}</h2>
            <ul class="pm-footer__list space-y-3 text-sm">
                <li><a href="{{ route('projects.index', ['locale' => $locale]) }}">{{ $label('پروژه‌های ملکی', 'Property projects', 'المشاريع العقارية') }}</a></li>
                <li><a href="{{ route('investor.panel', ['locale' => $locale]) }}">{{ $label('پنل سرمایه‌گذار', 'Investor panel', 'لوحة المستثمر') }}</a></li>
                <li><a href="{{ route('articles.index', ['locale' => $locale]) }}">{{ $label('اخبار و مقالات', 'News and articles', 'الأخبار والمقالات') }}</a></li>
                <li><a href="{{ route('contact', ['locale' => $locale]) }}">{{ $label('مشاوره و ارتباط با تیم', 'Talk to the team', 'تحدث مع الفريق') }}</a></li>
            </ul>
        </div>

        {{-- Quick links: the "footer" menu managed in the admin panel --}}
        <div>
            <h2 class="mb-5">{{ $label('لینک‌های سریع', 'Quick links', 'روابط سريعة') }}</h2>
            <ul class="pm-footer__list space-y-3 text-sm">
                @forelse ($footerItems as $item)
                    <li><a href="{{ $item->resolveUrl($locale) }}" target="{{ $item->target }}">{{ $item->displayLabel($locale) }}</a></li>
                @empty
                    <li><a href="{{ route('home', ['locale' => $locale]) }}">{{ $label('صفحه اصلی', 'Home', 'الرئيسية') }}</a></li>
                    <li><a href="{{ route('projects.index', ['locale' => $locale]) }}">{{ $label('پروژه‌ها', 'Projects', 'المشاريع') }}</a></li>
                    <li><a href="{{ route('contact', ['locale' => $locale]) }}">{{ $label('تماس با ما', 'Contact us', 'اتصل بنا') }}</a></li>
                @endforelse
            </ul>
        </div>

        {{-- Social --}}
        <div>
            <h2 class="mb-5">{{ $label('ما را دنبال کنید', 'Follow us', 'تابعنا') }}</h2>
            @if ($socialLinks->isNotEmpty())
                <div class="pm-footer__social flex flex-wrap gap-2">
                    @foreach ($socialLinks as $social)
                        <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer">{{ $social->displayLabel() }}</a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-white/60">{{ $label('شبکه‌های اجتماعی پس از تکمیل در پنل مدیریت اینجا نمایش داده می‌شوند.', 'Social links appear here once added in the admin panel.', 'ستظهر الشبكات الاجتماعية هنا بعد إضافتها من لوحة الإدارة.') }}</p>
            @endif
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="mt-5 inline-flex items-center gap-2 rounded-lg bg-[#f5b83d] px-5 py-2.5 text-sm font-black !text-[#14213d] transition hover:bg-[#ffc94d]">
                {{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}
                <x-heroicon-o-arrow-left class="h-4 w-4 {{ $isFa || $isAr ? '' : 'rotate-180' }}" />
            </a>
        </div>
    </div>

    <div class="border-t border-white/10 py-5">
        <div class="container-site flex flex-wrap items-center justify-between gap-3 text-xs text-white/55">
            <span>طراحی شده با عشق ❤️ در <a href="https://bamboweb.ir/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#f5c451]">بامبو وب</a></span>
            <span>{{ $label('معرفی پروژه‌های ملکی', 'Property project catalogue', 'دليل المشاريع العقارية') }}</span>
        </div>
    </div>

    <button type="button" class="pm-footer__top" data-scroll-top aria-label="{{ $label('بازگشت به بالا', 'Back to top', 'العودة للأعلى') }}"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">
        <x-heroicon-o-chevron-up class="h-5 w-5" />
    </button>
    <script>
        (function () {
            var button = document.querySelector('[data-scroll-top]');
            if (!button) return;
            var toggle = function () { button.classList.toggle('is-visible', window.scrollY > 500); };
            window.addEventListener('scroll', toggle, { passive: true });
            toggle();
        })();
    </script>
</footer>
