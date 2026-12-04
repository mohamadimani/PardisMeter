@php
    use App\\Support\\Locales;
    use App\\Support\\SiteSettings;

    $locale = app()->getLocale();
    $dir = Locales::direction($locale);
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
    <meta name="theme-color" content="{{ \\App\\Support\\Themes::primaryHex() }}">
    <style>:root{ {!! \\App\\Support\\Themes::cssVariables() !!}{!! \\App\\Support\\Fonts::cssVariables() !!} }</style>

    @foreach (\\App\\Support\\Fonts::stylesheets() as $fontStylesheet)
        <link rel="stylesheet" href="{{ asset($fontStylesheet) }}">
    @endforeach

    @include('partials.seo')
    @if ($favicon = SiteSettings::get('favicon'))
        <link rel="icon" href="{{ \\Illuminate\\Support\\Facades\\Storage::disk('public')->url($favicon) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/pardis-meter-mark.svg') }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (filled(trim($__env->yieldPushContent('livewire'))))
        @livewireStyles
    @endif

    @if ($ga = $trackingId('google_analytics_id', '/^(G|UA)-[A-Z0-9-]+$/i'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $ga }}');
        </script>
    @endif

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
    <main id="main-content" class="flex-1">
        @yield('content')
    </main>
    @include('partials.footer')
    @include('partials.floating-contact')

    @if (filled(trim($__env->yieldPushContent('livewire'))))
        @livewireScripts
    @else
        @vite('resources/js/alpine.js')
    @endif

    @include('partials.analytics-beacon')
    {!! SiteSettings::get('body_scripts') !!}
</body>
</html>
