<?php

namespace App\Services;

use Illuminate\Support\Facades\View;

/**
 * Server-Side SEO, Open Graph, Twitter Card & Schema.org JSON-LD Builder.
 * Shares complete SEO metadata directly into the initial Blade HTML response so
 * Googlebot, Bing, WhatsApp, Facebook, and X see full metadata before JS runs.
 */
class SeoService
{
    public static function share(array $overrides = []): void
    {
        $baseUrl = self::stripWww(rtrim(config('app.url', url('/')), '/'));
        $canonical = self::stripWww($overrides['canonical'] ?? url()->current());
        $defaultTitle = 'SKARDU ORCHARDS — Premium Dried Fruits & Mountain Nuts from Baltistan';
        $defaultDescription = 'Shop naturally sun-dried unsulfured Halman apricots, hand-cracked Skardu mountain walnuts, white mulberries, sour cherries & linen gift boxes directly from Gilgit-Baltistan, Pakistan.';

        $title = $overrides['title'] ?? $defaultTitle;
        $description = $overrides['description'] ?? $defaultDescription;
        $image = self::absoluteUrl($overrides['image'] ?? '/assets/images/hero-orchard-table.jpg');
        $robots = $overrides['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1';
        $type = $overrides['type'] ?? 'website';

        $graph = [
            self::organizationSchema($baseUrl),
            self::websiteSchema($baseUrl),
        ];

        if (!empty($overrides['schemas']) && is_array($overrides['schemas'])) {
            foreach ($overrides['schemas'] as $schema) {
                $graph[] = $schema;
            }
        }

        View::share('seo', [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots,
            'type' => $type,
            'image' => $image,
            'image_alt' => $overrides['image_alt'] ?? 'SKARDU ORCHARDS — From the High Valleys of Baltistan',
            'preload_image' => !empty($overrides['preload_image']) ? self::absoluteUrl($overrides['preload_image']) : null,
            'price_amount' => $overrides['price_amount'] ?? null,
            'price_currency' => $overrides['price_currency'] ?? 'PKR',
            'noscript_heading' => $overrides['noscript_heading'] ?? $title,
            'noscript_summary' => $overrides['noscript_summary'] ?? $description,
            'json_ld' => json_encode([
                '@context' => 'https://schema.org',
                '@graph' => $graph,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public static function absoluteUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return self::stripWww($path);
        }
        return self::stripWww(url('/' . ltrim($path, '/')));
    }

    public static function stripWww(string $url): string
    {
        return (string) preg_replace('#^(https?://)www\.#i', '$1', $url);
    }

    public static function breadcrumbSchema(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => self::absoluteUrl($item['url']),
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    public static function productSchema(array $product): array
    {
        $productUrl = self::absoluteUrl('/products/' . $product['slug']);
        $images = array_map(fn ($img) => self::absoluteUrl($img), $product['gallery'] ?: [$product['image']]);
        $freeThreshold = (int) SettingService::get('free_shipping_threshold_pkr', 6000);
        $priceValidUntil = now()->endOfYear()->toDateString();
        $returnPolicy = self::merchantReturnPolicy();

        $offers = [];
        $prices = [];
        $anyInStock = false;

        foreach ($product['variants'] as $v) {
            $price = (int) $v['price'];
            $prices[] = $price;
            if (!empty($v['in_stock'])) {
                $anyInStock = true;
            }
            $shippingRatePkr = $price >= $freeThreshold ? 0 : 350;

            $offers[] = [
                '@type' => 'Offer',
                'sku' => $v['sku'],
                'name' => "{$product['name']} ({$v['weight']})",
                'url' => $productUrl,
                'priceCurrency' => 'PKR',
                'price' => (string) $price,
                'priceValidUntil' => $priceValidUntil,
                'availability' => !empty($v['in_stock'])
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => 'SKARDU ORCHARDS',
                ],
                'hasMerchantReturnPolicy' => $returnPolicy,
                'shippingDetails' => [
                    '@type' => 'OfferShippingDetails',
                    'shippingRate' => [
                        '@type' => 'MonetaryAmount',
                        'value' => (string) $shippingRatePkr,
                        'currency' => 'PKR',
                    ],
                    'shippingDestination' => [
                        '@type' => 'DefinedRegion',
                        'addressCountry' => 'PK',
                    ],
                    'deliveryTime' => [
                        '@type' => 'ShippingDeliveryTime',
                        'handlingTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 1,
                            'maxValue' => 2,
                            'unitCode' => 'DAY',
                        ],
                        'transitTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 2,
                            'maxValue' => 5,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
            ];
        }

        $schema = [
            '@type' => 'Product',
            '@id' => "{$productUrl}#product",
            'url' => $productUrl,
            'name' => $product['name'],
            'description' => $product['full_description'] ?: $product['short_description'],
            'image' => $images,
            'sku' => $product['variants'][0]['sku'] ?? $product['slug'],
            'category' => $product['category_name'],
            'countryOfOrigin' => [
                '@type' => 'Country',
                'name' => 'Pakistan',
            ],
            'brand' => [
                '@type' => 'Brand',
                'name' => 'SKARDU ORCHARDS',
            ],
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'PKR',
                'lowPrice' => (string) (count($prices) ? min($prices) : 0),
                'highPrice' => (string) (count($prices) ? max($prices) : 0),
                'offerCount' => count($offers),
                'availability' => $anyInStock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'offers' => $offers,
            ],
        ];

        if (!empty($product['local_name'])) {
            $schema['alternateName'] = $product['local_name'];
        }

        if (!empty($product['variants'][0]['weight_grams'])) {
            $schema['weight'] = [
                '@type' => 'QuantitativeValue',
                'value' => (int) $product['variants'][0]['weight_grams'],
                'unitCode' => 'GRM',
            ];
        }

        if (!empty($product['reviews_count']) && !empty($product['rating_avg'])) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $product['rating_avg'],
                'reviewCount' => (int) $product['reviews_count'],
                'bestRating' => '5',
                'worstRating' => '1',
            ];

            if (!empty($product['reviews'])) {
                $schema['review'] = array_map(fn ($r) => [
                    '@type' => 'Review',
                    'author' => [
                        '@type' => 'Person',
                        'name' => $r['reviewer_name'],
                    ],
                    'datePublished' => $r['iso_date'] ?? now()->toDateString(),
                    'name' => $r['title'] ?: $product['name'],
                    'reviewBody' => $r['body'],
                    'reviewRating' => [
                        '@type' => 'Rating',
                        'ratingValue' => (string) $r['rating'],
                        'bestRating' => '5',
                        'worstRating' => '1',
                    ],
                ], array_slice($product['reviews'], 0, 5));
            }
        }

        return $schema;
    }

    public static function articleSchema(array $post): array
    {
        $baseUrl = self::stripWww(rtrim(config('app.url', url('/')), '/'));

        return [
            '@type' => 'Article',
            'headline' => $post['title'],
            'description' => $post['excerpt'],
            'image' => self::absoluteUrl($post['cover_image']),
            'datePublished' => $post['published_iso'] ?? now()->toAtomString(),
            'dateModified' => $post['updated_iso'] ?? $post['published_iso'] ?? now()->toAtomString(),
            'author' => [
                '@type' => 'Organization',
                'name' => $post['author_name'] ?: 'SKARDU ORCHARDS',
            ],
            'publisher' => [
                '@id' => "{$baseUrl}/#organization",
            ],
            'mainEntityOfPage' => self::absoluteUrl('/journal/' . $post['slug']),
        ];
    }

    public static function collectionSchema(string $name, string $description, string $path, array $products): array
    {
        return [
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'url' => self::absoluteUrl($path),
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($products),
                'itemListElement' => array_values(array_map(fn ($p, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'url' => self::absoluteUrl('/products/' . $p['slug']),
                    'name' => $p['name'],
                ], $products, array_keys($products))),
            ],
        ];
    }

    public static function faqSchema(array $qaPairs): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => [
                '@type' => 'Question',
                'name' => $qa['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $qa['a'],
                ],
            ], $qaPairs),
        ];
    }

    private static function merchantReturnPolicy(): array
    {
        return [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'PK',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => 2,
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/FreeReturn',
        ];
    }

    private static function organizationSchema(string $baseUrl): array
    {
        $settings = SettingService::all();
        $sameAs = array_values(array_filter([
            $settings['instagram_url'] ?? '',
            $settings['facebook_url'] ?? '',
        ]));

        $schema = [
            '@type' => ['Organization', 'OnlineStore'],
            '@id' => "{$baseUrl}/#organization",
            'name' => $settings['brand_name'] ?: 'SKARDU ORCHARDS',
            'slogan' => $settings['tagline'] ?: 'From the High Valleys of Baltistan',
            'url' => $baseUrl,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => self::absoluteUrl('/assets/brand/logo-primary.png'),
            ],
            'image' => self::absoluteUrl('/assets/images/hero-orchard-table.jpg'),
            'email' => $settings['contact_email'],
            'telephone' => $settings['phone'],
            'priceRange' => 'PKR 260 – PKR 16,800',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Skardu',
                'addressRegion' => 'Gilgit-Baltistan',
                'addressCountry' => 'PK',
            ],
            'geo' => [
                '@type' => 'GeoCoordinates',
                'latitude' => 35.2971,
                'longitude' => 75.6333,
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => $settings['phone'],
                'contactType' => 'customer service',
                'areaServed' => 'PK',
                'availableLanguage' => ['English', 'Urdu'],
            ],
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Pakistan',
            ],
            'hasMerchantReturnPolicy' => self::merchantReturnPolicy(),
        ];

        if (!empty($sameAs)) {
            $schema['sameAs'] = $sameAs;
        }

        return $schema;
    }

    private static function websiteSchema(string $baseUrl): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => "{$baseUrl}/#website",
            'url' => $baseUrl,
            'name' => 'SKARDU ORCHARDS',
            'publisher' => ['@id' => "{$baseUrl}/#organization"],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => "{$baseUrl}/shop?q={search_term_string}",
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}
