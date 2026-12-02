<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function home(): Response
    {
        $categories = $this->catalog->getCategories();
        $products = $this->catalog->getProducts();
        $featured = $this->catalog->getFeaturedProducts();
        $giftBox = $this->catalog->findProductBySlug('the-baltistan-harvest-box');

        SeoService::share([
            'title' => 'SKARDU ORCHARDS — Organic Dried Fruits & Mountain Walnuts from Baltistan',
            'description' => 'Buy naturally sun-dried unsulfured Halman apricots, hand-cracked Skardu mountain walnuts, Baltistan white mulberries, sour cherries & linen gift boxes directly from Gilgit-Baltistan, Pakistan.',
            'canonical' => url('/'),
            'image' => '/assets/images/hero-orchard-table.jpg',
            'schemas' => [
                SeoService::collectionSchema(
                    'SKARDU ORCHARDS Featured Harvests',
                    'Single-valley sun-dried fruits and mountain nuts harvested in Skardu, Gilgit-Baltistan.',
                    '/',
                    $featured
                ),
            ],
        ]);

        return Inertia::render('Home', [
            'categories' => $categories,
            'featuredProducts' => $featured,
            'allProducts' => $products,
            'giftBox' => $giftBox,
        ]);
    }

    public function shop(Request $request): Response
    {
        $products = $this->catalog->getProducts();

        SeoService::share([
            'title' => 'Shop Skardu Dried Fruits & Mountain Nuts Online Pakistan | SKARDU ORCHARDS',
            'description' => 'Browse all 13 single-valley Baltistan harvests: unsulfured dried apricots, paper-shell mountain walnuts, white & black mulberries, sour cherries, and curated gift boxes with nationwide Pakistan delivery.',
            'canonical' => url('/shop'),
            'image' => '/assets/images/cat-dried-apricots.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Shop All Harvests', 'url' => '/shop'],
                ]),
                SeoService::collectionSchema('All SKARDU ORCHARDS Harvests', 'Complete catalog of dried fruits, walnuts, and gift collections from Skardu, Gilgit-Baltistan.', '/shop', $products),
            ],
        ]);

        return Inertia::render('Shop', [
            'categories' => $this->catalog->getCategories(),
            'products' => $products,
            'initialCategory' => (string) $request->query('cat', 'all'),
            'initialQuery' => (string) $request->query('q', ''),
        ]);
    }

    public function category(string $slug): Response
    {
        $category = $this->catalog->findCategoryBySlug($slug);
        abort_if(!$category, 404);

        $products = $this->catalog->getProductsByCategory($slug);
        $title = $category['meta_title'] ?: "{$category['name']} ({$category['local_name']}) from Skardu, Baltistan | SKARDU ORCHARDS";
        $description = $category['meta_description'] ?: "{$category['tagline']} Harvested at {$category['elevation']} ({$category['harvest_window']}). Delivered fresh across Pakistan.";

        SeoService::share([
            'title' => $title,
            'description' => $description,
            'canonical' => url("/collections/{$category['slug']}"),
            'image' => $category['image'],
            'image_alt' => $category['alt'],
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Shop', 'url' => '/shop'],
                    ['name' => $category['name'], 'url' => "/collections/{$category['slug']}"],
                ]),
                SeoService::collectionSchema($category['name'], $description, "/collections/{$category['slug']}", $products),
            ],
        ]);

        return Inertia::render('Category', [
            'category' => $category,
            'categories' => $this->catalog->getCategories(),
            'products' => $products,
        ]);
    }

    public function product(string $slug): Response
    {
        $product = $this->catalog->findProductBySlug($slug);
        abort_if(!$product, 404);

        $title = $product['meta_title'] ?: "{$product['name']} — {$product['origin']} | SKARDU ORCHARDS";
        $description = $product['meta_description'] ?: "{$product['short_description']} Tasting notes: {$product['tasting_notes']}. Order online across Pakistan from PKR " . number_format($product['starting_price']) . '.';

        SeoService::share([
            'title' => $title,
            'description' => $description,
            'canonical' => url("/products/{$product['slug']}"),
            'type' => 'product',
            'image' => $product['image'],
            'image_alt' => $product['alt'],
            'price_amount' => $product['starting_price'],
            'price_currency' => 'PKR',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => $product['category_name'], 'url' => $product['category_slug'] === 'gift-collections' ? '/gifts' : "/collections/{$product['category_slug']}"],
                    ['name' => $product['name'], 'url' => "/products/{$product['slug']}"],
                ]),
                SeoService::productSchema($product),
            ],
        ]);

        return Inertia::render('Product', [
            'product' => $product,
            'relatedProducts' => $this->catalog->getRelatedProducts($product, 4),
        ]);
    }

    public function gifts(): Response
    {
        $giftProducts = $this->catalog->getProductsByCategory('gift-collections');

        SeoService::share([
            'title' => 'Luxury Dried Fruit Gift Boxes Pakistan — Eid & Corporate Gifting | SKARDU ORCHARDS',
            'description' => 'Warm-ivory linen presentation gift boxes featuring Skardu Halman apricots, mountain walnuts, white mulberries & sour cherries. Ideal for Eid, weddings, and corporate gifting across Pakistan.',
            'canonical' => url('/gifts'),
            'image' => '/assets/images/cat-gift-collections.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Gift Collections', 'url' => '/gifts'],
                ]),
                SeoService::collectionSchema('SKARDU ORCHARDS Gift Collections', 'Curated Baltistan dried fruit presentation gift boxes.', '/gifts', $giftProducts),
            ],
        ]);

        return Inertia::render('Gifts', [
            'giftProducts' => $giftProducts,
        ]);
    }

    public function story(): Response
    {
        SeoService::share([
            'title' => 'Our Story — Family Orchard Heritage in Baltistan | SKARDU ORCHARDS',
            'description' => 'How SKARDU ORCHARDS partners directly with Balti orchard families across Skardu, Shigar, Kharmang, Kachura, and Khaplu to preserve unsulfured high-valley dried fruit craft.',
            'canonical' => url('/our-story'),
            'image' => '/assets/images/story-orchard-farmer.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Our Story', 'url' => '/our-story'],
                ]),
            ],
        ]);

        return Inertia::render('OurStory');
    }

    public function origin(): Response
    {
        SeoService::share([
            'title' => 'Skardu & Baltistan Origin — Glacial Orchards & Harvest Calendar | SKARDU ORCHARDS',
            'description' => 'Explore the 2,228m–2,750m desert-alpine terroir of Skardu, Shigar, Kharmang, Khaplu, Kachura & Satpara—glacial meltwater terraces and the June–October Baltistan harvest calendar.',
            'canonical' => url('/our-origin'),
            'image' => '/assets/images/origin-skardu-valley.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Our Origin', 'url' => '/our-origin'],
                ]),
            ],
        ]);

        return Inertia::render('OurOrigin');
    }

    public function process(): Response
    {
        SeoService::share([
            'title' => 'Natural High-Altitude Sun Drying Process — Zero Sulfur | SKARDU ORCHARDS',
            'description' => 'Learn how SKARDU ORCHARDS hand-harvests, pits, and naturally sun-dries Baltistan apricots, cherries, and mulberries without sulfur dioxide or sugar glazing.',
            'canonical' => url('/our-process'),
            'image' => '/assets/images/process-sun-drying.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Our Process', 'url' => '/our-process'],
                ]),
            ],
        ]);

        return Inertia::render('OurProcess');
    }

    public function quality(): Response
    {
        SeoService::share([
            'title' => 'Quality, Direct Sourcing & Storage Standards | SKARDU ORCHARDS',
            'description' => 'Our zero-additive purity charter, single-valley grower traceability across Gilgit-Baltistan, and storage guide for keeping unsulfured dried fruits and walnuts fresh.',
            'canonical' => url('/quality-sourcing'),
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Quality & Sourcing', 'url' => '/quality-sourcing'],
                ]),
            ],
        ]);

        return Inertia::render('QualitySourcing');
    }

    public function wholesale(): Response
    {
        SeoService::share([
            'title' => 'Wholesale Dried Fruits & Export Partnerships from Pakistan | SKARDU ORCHARDS',
            'description' => 'Bulk culinary lots, specialty retail pouches, corporate Eid gift boxes, and international export allocations directly from Skardu, Gilgit-Baltistan.',
            'canonical' => url('/wholesale'),
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Wholesale & Partnerships', 'url' => '/wholesale'],
                ]),
            ],
        ]);

        return Inertia::render('Wholesale');
    }

    public function contact(): Response
    {
        SeoService::share([
            'title' => 'Contact Customer Care & Skardu Sourcing Desk | SKARDU ORCHARDS',
            'description' => 'Reach SKARDU ORCHARDS customer care for Pakistan order assistance, seasonal harvest arrivals, corporate gifting, or wholesale inquiries.',
            'canonical' => url('/contact'),
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Contact', 'url' => '/contact'],
                ]),
            ],
        ]);

        return Inertia::render('Contact');
    }

    public function faqs(): Response
    {
        $faqItems = [
            [
                'q' => 'Why are SKARDU ORCHARDS dried apricots warm golden-russet rather than bright neon orange?',
                'a' => 'Bright neon orange dried apricots owe their colour to sulfur dioxide gas treatment. Truly sun-dried, unsulfured Baltistan apricots naturally caramelise in alpine sunlight into deep amber, honey, and russet tones with zero chemical aftertaste.',
            ],
            [
                'q' => 'Are your dried cherries and white mulberries sweetened or oil-coated?',
                'a' => 'No. Both our dried sour/sweet cherries and white mulberries contain 100% pure fruit with zero added sugar syrups, zero sunflower oil glazes, and zero preservatives.',
            ],
            [
                'q' => 'How should I store dried fruits and cracked walnuts during Pakistan’s summer?',
                'a' => 'Keep pouches tightly sealed in a cool, dark cabinet. In hot or humid summer months, refrigerating opened pouches or storing cracked walnut halves in an airtight jar in the fridge protects natural oils and keeps apricots tender.',
            ],
            [
                'q' => 'Which payment methods are currently accepted in Pakistan?',
                'a' => 'We support nationwide Cash on Delivery (COD) and Direct Bank Transfer / IBFT / Raast. For gift boxes sent to another recipient, we recommend Direct Bank Transfer.',
            ],
            [
                'q' => 'How long does nationwide Pakistan delivery take?',
                'a' => 'Orders typically arrive within 2–4 working days in Gilgit-Baltistan, 3–5 working days in Islamabad, Rawalpindi, Lahore, and Karachi, and 4–7 working days for other Pakistani cities. Delivery is complimentary on orders over PKR 6,000.',
            ],
            [
                'q' => 'Do you ship internationally?',
                'a' => 'Direct retail checkout currently serves addresses across Pakistan. For international wholesale, gifting, or export allocations to the GCC, UK, Europe, or North America, please reach our trade desk via the Wholesale & Partnerships page.',
            ],
        ];

        SeoService::share([
            'title' => 'Frequently Asked Questions — Unsulfured Apricots, Storage & Pakistan Delivery | SKARDU ORCHARDS',
            'description' => 'Answers on why natural Baltistan apricots are golden-russet, summer storage for walnuts, Cash on Delivery & IBFT payments, and Pakistan shipping timelines.',
            'canonical' => url('/faqs'),
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'FAQs', 'url' => '/faqs'],
                ]),
                SeoService::faqSchema($faqItems),
            ],
        ]);

        return Inertia::render('Faqs');
    }

    public function shippingReturns(): Response
    {
        SeoService::share([
            'title' => 'Shipping Across Pakistan & Freshness Return Guarantee | SKARDU ORCHARDS',
            'description' => 'Pakistan courier delivery zones, transit times, complimentary shipping over PKR 6,000, and our 48-hour freshness replacement policy.',
            'canonical' => url('/shipping-returns'),
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Shipping & Returns', 'url' => '/shipping-returns'],
                ]),
            ],
        ]);

        return Inertia::render('ShippingReturns', [
            'shippingZones' => $this->catalog->getShippingZones(),
        ]);
    }

    public function privacy(): Response
    {
        SeoService::share([
            'title' => 'Privacy Policy | SKARDU ORCHARDS',
            'description' => 'How SKARDU ORCHARDS responsibly handles order, courier delivery, and correspondence information.',
            'canonical' => url('/privacy-policy'),
        ]);

        return Inertia::render('PrivacyPolicy');
    }

    public function terms(): Response
    {
        SeoService::share([
            'title' => 'Terms & Conditions | SKARDU ORCHARDS',
            'description' => 'Commercial terms covering seasonal agricultural goods, PKR pricing, COD & IBFT orders, and allergen notice.',
            'canonical' => url('/terms'),
        ]);

        return Inertia::render('Terms');
    }

    public function sitemap()
    {
        $categories = $this->catalog->getCategories();
        $products = $this->catalog->getProducts();

        return response()
            ->view('sitemap', compact('categories', 'products'))
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
