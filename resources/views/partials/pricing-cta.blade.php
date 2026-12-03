@php
    /**
     * The "pricing list" call to action, in one place.
     *
     * It appears in the header, the mobile menu and the hero, and the admin can
     * rename it from Settings, so the label and the URL are resolved here rather
     * than repeated at each call site — otherwise a rename would only take in
     * whichever copies happened to be updated.
     *
     * Route::has() rather than a bare route(): the header renders on every page,
     * so an unknown route name takes the whole site down. That is not a
     * hypothetical — a deploy with a stale route cache threw
     * "Route [pricing] not defined" from the header and the site went dark.
     *
     * The calculator icon is what tells this button apart from "سفارش پروژه"
     * next to it: two buttons of the same size with different words read as the
     * same button at a glance, and a visitor who cannot tell them apart clicks
     * neither. Pass ['icon' => false] where it would be noise.
     *
     * Usage:
     *   @include('partials.pricing-cta')
     *   @include('partials.pricing-cta', ['class' => 'btn-outline', 'icon' => false])
     */
    use App\Support\SiteSettings;

    $ctaLocale = app()->getLocale();
    $ctaHasRoute = \Illuminate\Support\Facades\Route::has('pricing');

    $ctaUrl = route($ctaHasRoute ? 'pricing' : 'quote', ['locale' => $ctaLocale]);

    // Admin override first, then the translated default.
    //
    // An override that is an email address is discarded. It is never a
    // deliberate button label — it is the browser's autofill writing the
    // owner's email into an empty settings field, which is exactly how this
    // button once went live reading "mohamadimahdi@yahoo.com".
    $ctaOverride = trim((string) SiteSettings::get('cta_pricing_label'));

    if (filter_var($ctaOverride, FILTER_VALIDATE_EMAIL)) {
        $ctaOverride = '';
    }

    $ctaText = $ctaHasRoute
        ? ($ctaOverride ?: __('site.nav.pricing'))
        : __('site.nav.quote');

    /*
     * Amber, not the brand colour.
     *
     * "سفارش پروژه" is already brand-solid, and two brand-coloured buttons side
     * by side read as one repeated control no matter what the labels say. A
     * different hue makes the pair legible at a glance, and amber is the warmer,
     * softer of the two — which matches what this button is: the low-commitment
     * look-before-you-buy option, not the ask.
     *
     * Fixed rather than theme-derived on purpose. It has to stay distinct from
     * --brand-*, and a tint of the theme would collapse into it.
     */
    $ctaClass = $class ?? 'btn bg-amber-500 text-white hover:bg-amber-600';
    $ctaIcon = $icon ?? true;
@endphp

<a href="{{ $ctaUrl }}" class="{{ $ctaClass }}">
    @if ($ctaIcon)
        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="4" y="2.5" width="16" height="19" rx="2"/>
            <path stroke-linecap="round" d="M8 7h8M8 11.5h2M8 15.5h2M14 11.5h2M14 15.5h2M11.5 18h5"/>
        </svg>
    @endif
    {{ $ctaText }}
</a>
