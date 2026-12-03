@php
    use App\Support\Locales;
    use App\Support\SiteSettings;
    $locale = app()->getLocale();
    $dir = Locales::direction($locale);

    /*
     * A tracking id is only rendered if it has the shape of one.
     *
     * These values go straight into a <script> and an <iframe> on every public
     * page. The panel now validates them on save, but a value saved before that
     * — the owner's email, put there by browser autofill — would otherwise keep
     * being injected until someone noticed and cleared it by hand.
     */
    $trackingId = function (string $key, string $pattern): ?string {
        $value = trim((string) SiteSettings::get($key));

        return $value !== '' && preg_match($pattern, $value) ? $value : null;
    };
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ \App\Support\Themes::primaryHex() }}">

    {{-- Active colour theme → overrides the `brand` palette (admin: Settings → Theme) --}}
    {{-- Active fonts → feed the `sans` and `display` families (admin: Settings → Font) --}}
    <style>:root{ {!! \App\Support\Themes::cssVariables() !!}{!! \App\Support\Fonts::cssVariables() !!} }</style>

    {{-- Only the chosen faces are fetched, and only once when both slots share one. --}}
    @foreach (\App\Support\Fonts::stylesheets() as $fontStylesheet)
        <link rel="stylesheet" href="{{ asset($fontStylesheet) }}">
    @endforeach

    @include('partials.seo')

    @if ($favicon = SiteSettings::get('favicon'))
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($favicon) }}">
    @endif

    {{-- Installable app (App\Http\Controllers\AppController). iOS ignores an SVG
         favicon on the home screen, so the app's own PNG icon is used there.
         is-app marks a page opened from the home screen, so the tab bar
         (partials/app-tabbar) shows before first paint. --}}
    <link rel="manifest" href="{{ route('app.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/app/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ SiteSettings::get('site_name', config('app.name')) }}">
    <script>
        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            document.documentElement.classList.add('is-app');
        }
    </script>

    {{-- Strings for the little surprises in resources/js/panda-fun.js --}}
    <script>
        window.bambooFun = @js([
            'consoleTitle' => __('site.fun.console_title'),
            'consoleBody' => __('site.fun.console_body'),
            'quoteUrl' => route('quote', ['locale' => $locale]),
            'tabAway' => __('site.fun.tab_away'),
            'tabBack' => __('site.fun.tab_back'),
            'yalda' => __('site.fun.yalda'),
            'nowruz' => __('site.fun.nowruz'),
            'copySource' => __('site.fun.copy_source'),
            'copyToast' => __('site.fun.copy_toast'),
            'pandaModeOn' => __('site.fun.panda_mode_on'),
            'pandaModeOff' => __('site.fun.panda_mode_off'),
            'gravityOn' => __('site.fun.gravity_on'),
            'gravityRestore' => __('site.fun.gravity_restore'),
            'gravityTilt' => __('site.fun.gravity_tilt'),
            // Only read once someone types "hack" (resources/js/hacker.js).
            'hacker' => __('site.fun.hacker') + ['urls' => [
                'projects' => route('projects.index', ['locale' => $locale]),
                'articles' => route('articles.index', ['locale' => $locale]),
                'hire' => route('quote', ['locale' => $locale]),
                'contact' => route('contact', ['locale' => $locale]),
            ]],
        ]);

        // Panda mode is applied before first paint, so a page opened while it
        // is on does not flash in colour first (resources/js/panda-mode.js).
        try {
            if (sessionStorage.getItem('pandaMode')) document.documentElement.classList.add('panda-mode');
        } catch (e) {}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Livewire assets are ~390 KB and only two pages mount a component, so
         they are pushed per page instead of loaded everywhere. A page that
         needs them does @push('livewire', 1) — see pages/contact. --}}
    @if (filled(trim($__env->yieldPushContent('livewire'))))
        @livewireStyles
    @endif

    {{-- Google Analytics 4 --}}
    @if ($ga = $trackingId('google_analytics_id', '/^(G|UA)-[A-Z0-9-]+$/i'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $ga }}');
        </script>
    @endif

    {{-- Google Tag Manager --}}
    @if ($gtm = $trackingId('google_tag_manager_id', '/^GTM-[A-Z0-9]+$/i'))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gtm }}');</script>
    @endif

    {!! SiteSettings::get('head_scripts') !!}
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-700">
    @if ($gtm = $trackingId('google_tag_manager_id', '/^GTM-[A-Z0-9]+$/i'))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtm }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif

    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
        {{ __('site.common.skip_to_content') }}
    </a>

    @include('partials.header')
    @include('partials.festival-banner')

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')

    @include('partials.floating-contact')

    @include('partials.app-tabbar')

    @if (filled(trim($__env->yieldPushContent('livewire'))))
        @livewireScripts
    @else
        {{-- Livewire ships its own Alpine, so this standalone copy loads only
             where Livewire does not. Including both throws "Alpine has already
             been initialised" and every x-data on the page stops working. --}}
        @vite('resources/js/alpine.js')
    @endif
    @include('partials.analytics-beacon')

    {!! SiteSettings::get('body_scripts') !!}
</body>
</html>
