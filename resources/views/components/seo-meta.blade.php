@props(['meta' => []])

@php
    $siteName = \App\Support\Brand::name($siteSettings ?? []);
    $title = \App\Support\Brand::normalize($meta['title'] ?? config('brand.seo.default_title', $siteName));
    $description = \App\Support\Brand::normalize(
        $meta['description'] ?? ($siteSettings['default_meta_description'] ?? config('brand.seo.default_description'))
    );
    $keywords = \App\Support\Brand::normalize($meta['keywords'] ?? config('brand.seo.default_keywords'));
    $canonical = \App\Support\Brand::canonicalUrl($meta['canonical'] ?? null);
    $ogType = $meta['og_type'] ?? 'website';
    $ogSiteName = $meta['og_site_name'] ?? $siteName;
    $ogImage = $meta['og_image'] ?? \App\Support\Brand::assetUrl((string) config('brand.seo.og_image', '/assets/images/every-days-tool-og.png'));
    $ogImageWidth = $meta['og_image_width'] ?? (int) config('brand.seo.og_image_width', 1200);
    $ogImageHeight = $meta['og_image_height'] ?? (int) config('brand.seo.og_image_height', 630);
    $ogLocale = $meta['og_locale'] ?? config('brand.locale', 'en_US');
    $robots = $meta['robots'] ?? 'index,follow';
    $googleVerification = $meta['google_verification'] ?? ($siteSettings['google_site_verification'] ?? config('brand.verification.google', ''));
    $bingVerification = $meta['bing_verification'] ?? ($siteSettings['bing_site_verification'] ?? config('brand.verification.bing', ''));
    $ga4Id = $meta['ga4_measurement_id'] ?? ($siteSettings['ga4_measurement_id'] ?? config('brand.analytics.ga4_measurement_id', ''));
    $schemas = $meta['schemas'] ?? (isset($meta['schema']) ? [$meta['schema']] : []);
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="keywords" content="{{ $keywords }}">
<meta name="robots" content="{{ $robots }}">
<meta name="author" content="{{ $siteName }}">
<meta name="theme-color" content="{{ config('brand.theme_color', '#155EEF') }}">
<link rel="canonical" href="{{ $canonical }}">

<link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/every-days-tool-favicon.svg') }}">
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">

@if(! empty($googleVerification))
<meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
@if(! empty($bingVerification))
<meta name="msvalidate.01" content="{{ $bingVerification }}">
@endif

<meta property="og:type" content="{{ $ogType }}">
<meta property="og:site_name" content="{{ $ogSiteName }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:width" content="{{ $ogImageWidth }}">
<meta property="og:image:height" content="{{ $ogImageHeight }}">
<meta property="og:locale" content="{{ $ogLocale }}">
@if($ogType === 'article' && ! empty($meta['published_time']))
<meta property="article:published_time" content="{{ $meta['published_time'] }}">
@endif
@if($ogType === 'article' && ! empty($meta['modified_time']))
<meta property="article:modified_time" content="{{ $meta['modified_time'] }}">
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $ogImage }}">

@if(! empty($ga4Id))
<script>
if (localStorage.getItem('edt_cookie_consent') === 'accepted') {
    var s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id={{ e($ga4Id) }}';
    document.head.appendChild(s);
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '{{ e($ga4Id) }}', { anonymize_ip: true });
}
</script>
@endif

@foreach($schemas as $schema)
<script type="application/ld+json">{!! \App\Support\Brand::normalize(json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) !!}</script>
@endforeach
