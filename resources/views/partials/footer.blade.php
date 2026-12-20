@php
    use App\Models\SocialLink;
    use App\Support\SiteSettings;

    $locale = app()->getLocale();
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $socialLinks = SocialLink::query()->active()->orderBy('sort_order')->get();
    $phone = SiteSettings::get('contact_phone');
    $email = SiteSettings::get('contact_email');
    $address = SiteSettings::get('contact_address');
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
@endphp

<footer class="pm-footer">
    <div class="container-site grid grid-cols-1 gap-3 py-3 md:grid-cols-2 lg:grid-cols-2 lg:gap-12">
        {{-- Contact details only: address, phone and email --}}
        <div class="min-w-0">
            <h2 class="mb-2">{{ $label('ارتباط با ما', 'Contact us', 'تواصل معنا') }}</h2>
            <div class="mt-1 flex flex-wrap items-start gap-x-8 gap-y-2 text-sm">
                @if (filled($address))
                    <p class="flex min-w-0 items-start gap-2">
                        <x-heroicon-o-map-pin class="mt-1 h-4 w-4 shrink-0 text-[#f5b83d]" />
                        <span>{{ $address }}</span>
                    </p>
                @endif
                @if (filled($phone))
                    <p class="flex items-center gap-2">
                        <x-heroicon-o-phone class="h-4 w-4 shrink-0 text-[#f5b83d]" />
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a>
                    </p>
                @endif
                @if (filled($email))
                    <p class="flex items-center gap-2">
                        <x-heroicon-o-envelope class="h-4 w-4 shrink-0 text-[#f5b83d]" />
                        <a href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a>
                    </p>
                @endif
                @if (blank($address) && blank($phone) && blank($email))
                    <p class="text-sm text-white/60">{{ $label('اطلاعات تماس پس از تکمیل در این بخش درج می‌شود.', 'Contact information will be added here when available.', 'ستضاف معلومات التواصل هنا عند توفرها.') }}</p>
                @endif
            </div>
        </div>

        {{-- Social links --}}
        <div class="min-w-0">
            <h2 class="mb-2">{{ $label('ما را دنبال کنید', 'Follow us', 'تابعنا') }}</h2>
            @if ($socialLinks->isNotEmpty())
                <div class="pm-footer__social">
                    @foreach ($socialLinks as $social)
                        <a href="{{ $social->url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="{{ $social->displayLabel() }}"
                           title="{{ $social->displayLabel() }}">
                            @include('partials.social-icon', ['platform' => $social->platform, 'socialLink' => $social])
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-white/60">{{ $label('شبکه‌های اجتماعی پس از تکمیل در پنل مدیریت اینجا نمایش داده می‌شوند.', 'Social links appear here once added in the admin panel.', 'ستظهر الشبكات الاجتماعية هنا بعد إضافتها من لوحة الإدارة.') }}</p>
            @endif
        </div>
    </div>

    <div class="border-t border-white/10 py-1.5">
        <div class="container-site flex flex-wrap items-center justify-between gap-1 text-xs text-white/65">
            <span>طراحی شده با عشق ❤️ در <a href="https://bamboweb.ir/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#f5c451]">بامبو وب</a></span>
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
