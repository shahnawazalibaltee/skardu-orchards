<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no">
    <meta name="theme-color" content="#542C2C">
    @php
        $seoData = $seo ?? [
            'title' => 'SKARDU ORCHARDS — From the High Valleys of Baltistan',
            'description' => 'Naturally sun-dried apricots, hand-cracked mountain walnuts, white mulberries, sour cherries & linen gift boxes directly from Skardu, Gilgit-Baltistan, Pakistan.',
            'canonical' => url()->current(),
            'robots' => 'index, follow',
            'type' => 'website',
            'image' => url('/assets/images/hero-orchard-table.jpg'),
            'image_alt' => 'SKARDU ORCHARDS — From the High Valleys of Baltistan',
            'price_amount' => null,
            'price_currency' => 'PKR',
            'json_ld' => null,
        ];
    @endphp
    <title inertia>{{ $seoData['title'] }}</title>
    <meta name="description" content="{{ $seoData['description'] }}" data-inertia="description">
    <meta name="robots" content="{{ $seoData['robots'] }}">
    <link rel="canonical" href="{{ $seoData['canonical'] }}">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="apple-touch-icon" href="/favicon.png">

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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
