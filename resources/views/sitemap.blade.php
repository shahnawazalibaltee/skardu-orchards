<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ url('/') }}</loc><priority>1.0</priority></url>
    <url><loc>{{ url('/shop') }}</loc><priority>0.9</priority></url>
    <url><loc>{{ url('/gifts') }}</loc><priority>0.85</priority></url>
    <url><loc>{{ url('/our-story') }}</loc><priority>0.8</priority></url>
    <url><loc>{{ url('/our-origin') }}</loc><priority>0.8</priority></url>
    <url><loc>{{ url('/our-process') }}</loc><priority>0.75</priority></url>
    <url><loc>{{ url('/quality-sourcing') }}</loc><priority>0.75</priority></url>
    <url><loc>{{ url('/wholesale') }}</loc><priority>0.75</priority></url>
    <url><loc>{{ url('/contact') }}</loc><priority>0.7</priority></url>
    <url><loc>{{ url('/faqs') }}</loc><priority>0.7</priority></url>
    <url><loc>{{ url('/shipping-returns') }}</loc><priority>0.65</priority></url>
    <url><loc>{{ url('/privacy-policy') }}</loc><priority>0.4</priority></url>
    <url><loc>{{ url('/terms') }}</loc><priority>0.4</priority></url>
    @foreach ($categories as $category)
    <url><loc>{{ url('/collections/' . $category['slug']) }}</loc><priority>0.8</priority></url>
    @endforeach
    @foreach ($products as $product)
    <url><loc>{{ url('/products/' . $product['slug']) }}</loc><priority>0.85</priority></url>
    @endforeach
</urlset>
