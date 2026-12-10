<!DOCTYPE html>
<html lang="en-PK">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <meta name="theme-color" content="#542C2C">
    @php
        $seoData = $seo ?? [
            'title' => 'SKARDU ORCHARDS — Premium Dried Fruits & Mountain Nuts from Baltistan',
            'description' => 'Naturally sun-dried apricots, hand-cracked mountain walnuts, white mulberries, sour cherries & linen gift boxes directly from Skardu, Gilgit-Baltistan, Pakistan.',
            'canonical' => url()->current(),
            'robots' => 'index, follow',
            'type' => 'website',
            'image' => url('/assets/images/hero-orchard-table.jpg'),
            'image_alt' => 'SKARDU ORCHARDS — From the High Valleys of Baltistan',
            'preload_image' => null,
            'price_amount' => null,
            'price_currency' => 'PKR',
            'noscript_heading' => 'SKARDU ORCHARDS — From the High Valleys of Baltistan',
            'noscript_summary' => 'Naturally sun-dried Baltistan apricots, mountain walnuts, Himalayan Shilajit, Chalghoza pine nuts, and curated gift boxes across Pakistan.',
            'json_ld' => null,
        ];
        $gscToken = trim((string) \App\Services\SettingService::get('google_site_verification', ''));
        $ga4Id = trim((string) \App\Services\SettingService::get('google_analytics_id', ''));
        $isValidGa4 = preg_match('/^G-[A-Z0-9]+$/i', $ga4Id) === 1;
    @endphp
    <title inertia>{{ $seoData['title'] }}</title>
    <meta name="description" content="{{ $seoData['description'] }}" data-inertia="description">
    <meta name="robots" content="{{ $seoData['robots'] }}">
    @if ($gscToken !== '')
    <meta name="google-site-verification" content="{{ $gscToken }}">
    @endif
    <link rel="canonical" href="{{ $seoData['canonical'] }}">
    <link rel="alternate" hreflang="en-PK" href="{{ $seoData['canonical'] }}">
    <link rel="alternate" hreflang="x-default" href="{{ $seoData['canonical'] }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96x96.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">

    @if (!empty($seoData['preload_image']))
    <link rel="preload" as="image" href="{{ $seoData['preload_image'] }}" fetchpriority="high">
    @endif

    <!-- Open Graph (WhatsApp, Facebook, LinkedIn Rich Previews) -->
    <meta property="og:site_name" content="SKARDU ORCHARDS">
    <meta property="og:locale" content="en_PK">
    <meta property="og:type" content="{{ $seoData['type'] }}">
    <meta property="og:title" content="{{ $seoData['title'] }}">
    <meta property="og:description" content="{{ $seoData['description'] }}">
    <meta property="og:url" content="{{ $seoData['canonical'] }}">
    <meta property="og:image" content="{{ $seoData['image'] }}">
    <meta property="og:image:alt" content="{{ $seoData['image_alt'] }}">
    @if (!empty($seoData['price_amount']))
    <meta property="product:price:amount" content="{{ $seoData['price_amount'] }}">
    <meta property="product:price:currency" content="{{ $seoData['price_currency'] }}">
    @endif

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoData['title'] }}">
    <meta name="twitter:description" content="{{ $seoData['description'] }}">
    <meta name="twitter:image" content="{{ $seoData['image'] }}">

    @if (!empty($seoData['json_ld']))
    <script type="application/ld+json">{!! $seoData['json_ld'] !!}</script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;1,9..40,400&display=swap" rel="stylesheet">

    @if ($isValidGa4)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ $ga4Id }}');
    </script>
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
    <noscript>
        <div style="max-width: 780px; margin: 2rem auto; padding: 1.5rem; font-family: Georgia, serif; color: #23201E; background: #F7F5F0;">
            <h1>{{ $seoData['noscript_heading'] ?? $seoData['title'] }}</h1>
            <p>{{ $seoData['noscript_summary'] ?? $seoData['description'] }}</p>
            <nav aria-label="SKARDU ORCHARDS Collections">
                <a href="{{ url('/shop') }}">Shop All Harvests</a> ·
                <a href="{{ url('/collections/dried-apricots') }}">Dried Apricots</a> ·
                <a href="{{ url('/collections/walnuts') }}">Mountain Walnuts</a> ·
                <a href="{{ url('/collections/shilajit-wellness') }}">Himalayan Shilajit</a> ·
                <a href="{{ url('/collections/mountain-nuts-seeds') }}">Chalghoza &amp; Mountain Nuts</a> ·
                <a href="{{ url('/collections/oils-honey-preserves') }}">Oils &amp; Raw Honey</a> ·
                <a href="{{ url('/gifts') }}">Gift Collections</a> ·
                <a href="{{ url('/journal') }}">Orchard Journal</a>
            </nav>
        </div>
    </noscript>
</body>
</html>
