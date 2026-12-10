@php
    $latestMod = collect($products ?? [])
        ->pluck('updated_at')
        ->filter()
        ->sortDesc()
        ->first();
    $latestJournalMod = collect($journalPosts ?? [])
        ->map(fn ($p) => $p->updated_at?->toAtomString())
        ->filter()
        ->sortDesc()
        ->first() ?: $latestMod;
@endphp
<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/') }}</loc>
        @if ($latestMod)<lastmod>{{ $latestMod }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl('/assets/images/hero-orchard-table.jpg') }}</image:loc>
            <image:title>SKARDU ORCHARDS — Sun-Dried Baltistan Apricots &amp; Mountain Walnuts</image:title>
        </image:image>
    </url>
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/shop') }}</loc>
        @if ($latestMod)<lastmod>{{ $latestMod }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>0.95</priority>
    </url>
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/gifts') }}</loc>
        @if ($latestMod)<lastmod>{{ $latestMod }}</lastmod>@endif
        <changefreq>monthly</changefreq>
        <priority>0.9</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl('/assets/images/cat-gift-collections.jpg') }}</image:loc>
            <image:title>SKARDU ORCHARDS — Luxury Linen Gift Collections</image:title>
        </image:image>
    </url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/build-a-box') }}</loc><changefreq>monthly</changefreq><priority>0.85</priority></url>
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/journal') }}</loc>
        @if ($latestJournalMod)<lastmod>{{ $latestJournalMod }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>0.85</priority>
    </url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/our-story') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/our-origin') }}</loc><changefreq>monthly</changefreq><priority>0.85</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/our-process') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/quality-sourcing') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/wholesale') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/contact') }}</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/faqs') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/shipping-returns') }}</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/track-order') }}</loc><changefreq>monthly</changefreq><priority>0.4</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/privacy-policy') }}</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
    <url><loc>{{ \App\Services\SeoService::absoluteUrl('/terms') }}</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
    @foreach ($categories as $category)
    @if ($category['slug'] !== 'gift-collections')
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/collections/' . $category['slug']) }}</loc>
        @if (!empty($category['updated_at']))<lastmod>{{ $category['updated_at'] }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>0.88</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl($category['image']) }}</image:loc>
            <image:title>{{ $category['name'] }} — SKARDU ORCHARDS</image:title>
        </image:image>
    </url>
    @endif
    @endforeach
    @foreach ($products as $product)
    @php
        $sitemapImgs = collect(array_merge([$product['image']], $product['gallery'] ?? []))
            ->filter()
            ->unique()
            ->take(3)
            ->values();
    @endphp
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/products/' . $product['slug']) }}</loc>
        @if (!empty($product['updated_at']))<lastmod>{{ $product['updated_at'] }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        @foreach ($sitemapImgs as $imgIdx => $imgPath)
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl($imgPath) }}</image:loc>
            <image:title>{{ $product['name'] }} — {{ $product['origin'] }}@if ($imgIdx > 0) (View {{ $imgIdx + 1 }})@endif</image:title>
        </image:image>
        @endforeach
    </url>
    @endforeach
    @foreach ($journalPosts ?? [] as $post)
    <url>
        <loc>{{ \App\Services\SeoService::absoluteUrl('/journal/' . $post->slug) }}</loc>
        @if ($post->updated_at)<lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>@endif
        <changefreq>monthly</changefreq>
        <priority>0.82</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl($post->cover_image_url) }}</image:loc>
            <image:title>{{ $post->title }} — SKARDU ORCHARDS</image:title>
        </image:image>
    </url>
    @endforeach
</urlset>
