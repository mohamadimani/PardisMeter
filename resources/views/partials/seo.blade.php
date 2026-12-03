@php
    use App\Support\Locales;
    use App\Support\Seo;
    use App\Support\SiteSettings;

    /** @var \App\Support\Seo $seo */
    $seo = $seo ?? Seo::make();

    $siteName = SiteSettings::get('site_name', config('app.name'));
    $title = $seo->resolvedTitle();
    $desc = $seo->resolvedDescription();
    $keywords = $seo->resolvedKeywords();
    $image = $seo->resolvedImage();
    $canonical = $seo->resolvedCanonical();
    $locale = app()->getLocale();

    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    // Global Organization schema
    $orgSchema = Seo::clean([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $siteName,
        'url' => url('/' . $locale),
        'logo' => SiteSettings::get('logo') ? \Illuminate\Support\Facades\Storage::disk('public')->url(SiteSettings::get('logo')) : null,
        'description' => SiteSettings::get('site_tagline'),
        'email' => SiteSettings::get('contact_email'),
        'telephone' => SiteSettings::get('contact_phone'),
        'sameAs' => \App\Models\SocialLink::query()->active()->pluck('url')->all(),
    ]);

    // Global WebSite schema
    $siteSchema = Seo::clean([
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $siteName,
        'url' => url('/' . $locale),
        'inLanguage' => $locale,
    ]);
@endphp
<title>{{ $title }}</title>
@if ($desc)
    <meta name="description" content="{{ $desc }}">
@endif
@if ($keywords)
    <meta name="keywords" content="{{ $keywords }}">
@endif
<link rel="canonical" href="{{ $canonical }}">
<meta name="robots" content="{{ $seo->noindex ? 'noindex, nofollow' : 'index, follow' }}">
@if ($gsv = SiteSettings::get('google_site_verification'))
    <meta name="google-site-verification" content="{{ $gsv }}">
@endif

{{-- hreflang alternates --}}
@foreach ($seo->alternates as $altLocale => $altUrl)
    <link rel="alternate" hreflang="{{ Locales::hreflang($altLocale) }}" href="{{ $altUrl }}">
@endforeach
@if (! empty($seo->alternates))
    <link rel="alternate" hreflang="x-default" href="{{ $seo->alternates[Locales::xDefault()] ?? array_values($seo->alternates)[0] }}">
@endif

{{-- Open Graph --}}
<meta property="og:type" content="{{ $seo->type }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title }}">
@if ($desc)
    <meta property="og:description" content="{{ $desc }}">
@endif
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="{{ Locales::ogLocale($locale) }}">
@foreach (Locales::others() as $otherLocale => $info)
    <meta property="og:locale:alternate" content="{{ Locales::ogLocale($otherLocale) }}">
@endforeach
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:alt" content="{{ $title }}">
@endif

{{-- Twitter Card --}}
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $title }}">
@if ($desc)
    <meta name="twitter:description" content="{{ $desc }}">
@endif
@if ($image)
    <meta name="twitter:image" content="{{ $image }}">
@endif

{{-- Structured data --}}
<script type="application/ld+json">{!! json_encode($orgSchema, $jsonFlags) !!}</script>
<script type="application/ld+json">{!! json_encode($siteSchema, $jsonFlags) !!}</script>
@foreach ($seo->schemas as $schema)
    <script type="application/ld+json">{!! json_encode(Seo::clean($schema), $jsonFlags) !!}</script>
@endforeach
