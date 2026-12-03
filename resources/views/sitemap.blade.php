<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <url>
        <loc>{{ url('/') }}</loc>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
        <image:image>
            <image:loc>{{ url('/assets/images/hero-orchard-table.jpg') }}</image:loc>
            <image:title>SKARDU ORCHARDS — Sun-Dried Baltistan Apricots &amp; Mountain Walnuts</image:title>
        </image:image>
    </url>
    <url><loc>{{ url('/shop') }}</loc><changefreq>weekly</changefreq><priority>0.95</priority></url>
    <url>
        <loc>{{ url('/gifts') }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.9</priority>
        <image:image>
            <image:loc>{{ url('/assets/images/cat-gift-collections.jpg') }}</image:loc>
            <image:title>SKARDU ORCHARDS — Luxury Linen Gift Collections</image:title>
        </image:image>
    </url>
    <url><loc>{{ url('/build-a-box') }}</loc><changefreq>monthly</changefreq><priority>0.85</priority></url>
    <url><loc>{{ url('/journal') }}</loc><changefreq>weekly</changefreq><priority>0.85</priority></url>
    <url><loc>{{ url('/track-order') }}</loc><changefreq>monthly</changefreq><priority>0.6</priority></url>
    <url><loc>{{ url('/our-story') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ url('/our-origin') }}</loc><changefreq>monthly</changefreq><priority>0.85</priority></url>
    <url><loc>{{ url('/our-process') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ url('/quality-sourcing') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ url('/wholesale') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ url('/contact') }}</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>
    <url><loc>{{ url('/faqs') }}</loc><changefreq>monthly</changefreq><priority>0.8</priority></url>
    <url><loc>{{ url('/shipping-returns') }}</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>
    <url><loc>{{ url('/privacy-policy') }}</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
    <url><loc>{{ url('/terms') }}</loc><changefreq>yearly</changefreq><priority>0.3</priority></url>
    @foreach ($categories as $category)
    @if ($category['slug'] !== 'gift-collections')
    <url>
        <loc>{{ url('/collections/' . $category['slug']) }}</loc>
        @if (!empty($category['updated_at']))<lastmod>{{ $category['updated_at'] }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>0.85</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl($category['image']) }}</image:loc>
            <image:title>{{ $category['name'] }} — SKARDU ORCHARDS</image:title>
        </image:image>
    </url>
    @endif
    @endforeach
    @foreach ($products as $product)
    <url>
        <loc>{{ url('/products/' . $product['slug']) }}</loc>
        @if (!empty($product['updated_at']))<lastmod>{{ $product['updated_at'] }}</lastmod>@endif
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl($product['image']) }}</image:loc>
            <image:title>{{ $product['name'] }} — {{ $product['origin'] }}</image:title>
        </image:image>
    </url>
    @endforeach
    @foreach ($journalPosts ?? [] as $post)
    <url>
        <loc>{{ url('/journal/' . $post->slug) }}</loc>
        @if ($post->updated_at)<lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>@endif
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
        <image:image>
            <image:loc>{{ \App\Services\SeoService::absoluteUrl($post->cover_image_url) }}</image:loc>
            <image:title>{{ $post->title }} — SKARDU ORCHARDS</image:title>
        </image:image>
    </url>
    @endforeach
</urlset>
