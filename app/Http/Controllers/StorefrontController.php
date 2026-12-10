<?php

namespace App\Http\Controllers;

use App\Models\JournalPost;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\StockAlert;
use App\Services\CatalogService;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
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

        $homeTabSlugs = [
            'dried-apricots',
            'walnuts',
            'shilajit-wellness',
            'mountain-nuts-seeds',
            'dried-fruits-berries',
            'oils-honey-preserves',
            'artisan-bars-confections',
        ];
        $tabBuckets = [];
        $homeShelfProducts = [];
        foreach ($products as $p) {
            $slug = $p['category_slug'] ?? '';
            if (! in_array($slug, $homeTabSlugs, true)) {
                continue;
            }
            $tabBuckets[$slug] = ($tabBuckets[$slug] ?? 0) + 1;
            if ($tabBuckets[$slug] <= 8) {
                $homeShelfProducts[] = $this->toCardProduct($p);
            }
        }

        SeoService::share([
            'title' => 'SKARDU ORCHARDS — Organic Dried Fruits, Shilajit & Mountain Walnuts from Baltistan',
            'description' => 'Buy naturally sun-dried unsulfured Halman apricots, Himalayan Shilajit, Chalghoza pine nuts, hand-cracked Skardu mountain walnuts, mulberries & linen gift boxes directly from Gilgit-Baltistan, Pakistan.',
            'canonical' => url('/'),
            'image' => '/assets/images/hero-orchard-table.jpg',
            'preload_image' => '/assets/images/hero-orchard-table.jpg',
            'noscript_heading' => 'SKARDU ORCHARDS — Grown in Glacial Valleys. Sun-Dried at Altitude.',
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
            'featuredProducts' => array_map([$this, 'toCardProduct'], array_slice($featured, 0, 8)),
            'allProducts' => $homeShelfProducts,
            'totalProductsCount' => count($products),
            'giftBox' => $giftBox ? $this->toCardProduct($giftBox) : null,
        ]);
    }

    public function shop(Request $request): Response
    {
        $products = $this->catalog->getProducts();

        SeoService::share([
            'title' => 'Shop Skardu Dried Fruits, Shilajit & Mountain Nuts Online Pakistan | SKARDU ORCHARDS',
            'description' => 'Browse all ' . count($products) . ' authentic Baltistan harvests: sun-dried apricots, mountain walnuts, Himalayan Shilajit, Chalghoza pine nuts, figs, raw honey, cold-pressed oils, Kilawo & curated gift boxes across Pakistan.',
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
            'products' => array_map([$this, 'toCardProduct'], $products),
            'initialCategory' => (string) $request->query('cat', 'all'),
            'initialQuery' => (string) $request->query('q', ''),
            'initialSort' => (string) $request->query('sort', 'featured'),
            'initialQuick' => (string) $request->query('quick', ''),
        ]);
    }

    /**
     * Slim product payload for Home and Shop listing grids (cuts Inertia JSON payload ~70%).
     */
    private function toCardProduct(array $p): array
    {
        return [
            'id' => $p['id'],
            'slug' => $p['slug'],
            'category_slug' => $p['category_slug'],
            'category_name' => $p['category_name'],
            'name' => $p['name'],
            'local_name' => $p['local_name'],
            'origin' => $p['origin'],
            'tasting_notes' => $p['tasting_notes'],
            'badge' => $p['badge'],
            'image' => $p['image'],
            'gallery' => array_slice($p['gallery'] ?? [], 0, 2),
            'alt' => $p['alt'],
            'is_featured' => $p['is_featured'],
            'starting_price' => $p['starting_price'],
            'variants' => $p['variants'],
        ];
    }

    public function category(string $slug): Response|RedirectResponse
    {
        $category = $this->catalog->findCategoryBySlug($slug);
        if (! $category && in_array(strtolower($slug), ['shilajit', 'salajeet', 'himalayan-shilajit'], true)) {
            return redirect('/collections/shilajit-wellness', 301);
        }
        abort_if(!$category, 404);

        $products = $this->catalog->getProductsByCategory($slug);
        $faqs = $this->categoryFaqs($category);
        $title = $category['meta_title'] ?: "Buy {$category['name']} ({$category['local_name']}) Online in Pakistan | SKARDU ORCHARDS";
        $description = $category['meta_description'] ?: "{$category['tagline']} Harvested at {$category['elevation']} ({$category['harvest_window']}). Delivered fresh across Pakistan.";

        SeoService::share([
            'title' => $title,
            'description' => $description,
            'canonical' => url("/collections/{$category['slug']}"),
            'image' => $category['image'],
            'preload_image' => $category['image'],
            'image_alt' => $category['alt'],
            'noscript_heading' => "{$category['name']} — {$category['local_name']}",
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Shop', 'url' => '/shop'],
                    ['name' => $category['name'], 'url' => "/collections/{$category['slug']}"],
                ]),
                SeoService::collectionSchema($category['name'], $description, "/collections/{$category['slug']}", $products),
                SeoService::faqSchema($faqs),
            ],
        ]);

        return Inertia::render('Category', [
            'category' => $category,
            'categories' => $this->catalog->getCategories(),
            'products' => array_map([$this, 'toCardProduct'], $products),
            'faqs' => $faqs,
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
            'preload_image' => $product['image'],
            'image_alt' => $product['alt'],
            'noscript_heading' => $product['name'],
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

    public function buildBox(): Response
    {
        $boxProduct = $this->catalog->findProductBySlug('custom-baltistan-gift-box');
        $boxCategorySlugs = [
            'dried-apricots',
            'walnuts',
            'dried-mulberries',
            'dried-cherries',
            'mountain-nuts-seeds',
            'dried-fruits-berries',
        ];
        // Protect flat-priced Build-a-Box margin: cap eligible harvests at <= PKR 6,500/kg equivalent
        $harvestOptions = collect($this->catalog->getProducts())
            ->filter(function ($p) use ($boxCategorySlugs) {
                if (! in_array($p['category_slug'], $boxCategorySlugs, true)) {
                    return false;
                }
                $firstVariant = $p['variants'][0] ?? null;
                if (! $firstVariant) {
                    return false;
                }
                $grams = (int) ($firstVariant['weight_grams'] ?? 0);
                $price = (int) ($firstVariant['price'] ?? 0);
                $perKgPkr = $grams > 0 ? (int) round(($price / $grams) * 1000) : $price;

                return $perKgPkr <= 6500;
            })
            ->map(fn ($p) => $this->toCardProduct($p))
            ->values()
            ->all();

        SeoService::share([
            'title' => 'Build Your Own Baltistan Gift Box Studio | SKARDU ORCHARDS',
            'description' => 'Compose a custom 4- or 6-compartment warm-ivory linen gift chest filled with your choice of Skardu Halman apricots, hand-cracked mountain walnuts, white mulberries, and sour cherries.',
            'canonical' => url('/build-a-box'),
            'image' => '/assets/images/prod-tasting-chest.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Gift Collections', 'url' => '/gifts'],
                    ['name' => 'Build Your Own Gift Box', 'url' => '/build-a-box'],
                ]),
            ],
        ]);

        return Inertia::render('BuildBox', [
            'boxProduct' => $boxProduct,
            'harvestOptions' => $harvestOptions,
        ]);
    }

    public function journalIndex(): Response
    {
        $posts = JournalPost::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (JournalPost $p) => [
                'slug' => $p->slug,
                'title' => $p->title,
                'subtitle' => $p->subtitle,
                'category' => $p->category,
                'excerpt' => $p->excerpt,
                'cover_image' => $p->cover_image_url,
                'cover_alt' => $p->cover_alt ?: $p->title,
                'author_name' => $p->author_name,
                'read_time_minutes' => $p->read_time_minutes,
                'published_label' => ($p->published_at ?? $p->created_at)?->format('j F Y'),
            ])
            ->all();

        SeoService::share([
            'title' => 'Orchard Journal — Baltistan Harvest Notes, Provenance & Gifting | SKARDU ORCHARDS',
            'description' => 'Stories from Skardu, Shigar, Kharmang, and Khaplu orchards: unsulfured sun-drying craft, high-altitude walnut terroir, storage guides, and luxury mountain gifting.',
            'canonical' => url('/journal'),
            'image' => '/assets/images/origin-skardu-valley.jpg',
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Orchard Journal', 'url' => '/journal'],
                ]),
            ],
        ]);

        return Inertia::render('JournalIndex', [
            'posts' => $posts,
        ]);
    }

    public function journalShow(string $slug): Response
    {
        $post = JournalPost::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $related = JournalPost::query()
            ->where('is_published', true)
            ->where('id', '!=', $post->id)
            ->orderByDesc('published_at')
            ->limit(2)
            ->get()
            ->map(fn (JournalPost $p) => [
                'slug' => $p->slug,
                'title' => $p->title,
                'category' => $p->category,
                'excerpt' => $p->excerpt,
                'cover_image' => $p->cover_image_url,
                'read_time_minutes' => $p->read_time_minutes,
                'published_label' => ($p->published_at ?? $p->created_at)?->format('j F Y'),
            ])
            ->all();

        $title = $post->meta_title ?: "{$post->title} | Orchard Journal — SKARDU ORCHARDS";
        $description = $post->meta_description ?: $post->excerpt;

        $articleData = [
            'slug' => $post->slug,
            'title' => $post->title,
            'subtitle' => $post->subtitle,
            'category' => $post->category,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'cover_image' => $post->cover_image_url,
            'cover_alt' => $post->cover_alt ?: $post->title,
            'author_name' => $post->author_name,
            'read_time_minutes' => $post->read_time_minutes,
            'published_label' => ($post->published_at ?? $post->created_at)?->format('j F Y'),
            'published_iso' => ($post->published_at ?? $post->created_at)?->toAtomString(),
            'updated_iso' => $post->updated_at?->toAtomString(),
        ];

        SeoService::share([
            'title' => $title,
            'description' => $description,
            'canonical' => url("/journal/{$post->slug}"),
            'type' => 'article',
            'image' => $post->cover_image_url,
            'image_alt' => $post->cover_alt ?: $post->title,
            'schemas' => [
                SeoService::breadcrumbSchema([
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Orchard Journal', 'url' => '/journal'],
                    ['name' => $post->title, 'url' => "/journal/{$post->slug}"],
                ]),
                SeoService::articleSchema($articleData),
            ],
        ]);

        $articleCategoryMap = [
            'pure-himalayan-shilajit-skardu-purity-guide-pakistan' => ['slug' => 'shilajit-wellness', 'label' => 'Himalayan Shilajit'],
            'chalghoza-pine-nuts-pakistan-fresh-harvest-guide' => ['slug' => 'mountain-nuts-seeds', 'label' => 'Nuts & Mountain Seeds'],
            'cold-pressed-apricot-oil-raw-himalayan-honey-skardu' => ['slug' => 'oils-honey-preserves', 'label' => 'Oils, Honey & Jams'],
            'why-unsulfured-baltistan-apricots-are-never-bright-orange' => ['slug' => 'dried-apricots', 'label' => 'Dried Apricots'],
            'skardu-paper-shell-walnuts-altitude-terroir' => ['slug' => 'walnuts', 'label' => 'Mountain Walnuts'],
            'thoughtful-mountain-gifting-linen-chests-pakistan' => ['slug' => 'gift-collections', 'label' => 'Gift Collections'],
        ];
        $matchedCollection = $articleCategoryMap[$post->slug] ?? null;
        $rawRecommended = $matchedCollection
            ? $this->catalog->getProductsByCategory($matchedCollection['slug'])
            : $this->catalog->getFeaturedProducts();
        if (empty($rawRecommended)) {
            $rawRecommended = $this->catalog->getFeaturedProducts();
        }
        $recommendedProducts = array_map([$this, 'toCardProduct'], array_slice($rawRecommended, 0, 3));

        return Inertia::render('JournalShow', [
            'post' => $articleData,
            'relatedPosts' => $related,
            'recommendedProducts' => $recommendedProducts,
            'recommendedCollection' => $matchedCollection
                ? [
                    'name' => $matchedCollection['label'],
                    'href' => $matchedCollection['slug'] === 'gift-collections'
                        ? '/gifts'
                        : '/collections/' . $matchedCollection['slug'],
                ]
                : null,
        ]);
    }

    public function storeReview(Request $request, string $slug): RedirectResponse
    {
        $product = Product::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $data = $request->validate([
            'reviewer_name' => ['required', 'string', 'max:100'],
            'reviewer_city' => ['nullable', 'string', 'max:80'],
            'reviewer_email' => ['required', 'email', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:140'],
            'body' => ['required', 'string', 'min:12', 'max:1500'],
        ]);

        $email = strtolower(trim($data['reviewer_email']));
        $matchingOrder = Order::query()
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest('id')
            ->first();

        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $request->user()?->id,
            'order_id' => $matchingOrder?->id,
            'reviewer_name' => trim($data['reviewer_name']),
            'reviewer_city' => filled($data['reviewer_city'] ?? null) ? trim($data['reviewer_city']) : null,
            'reviewer_email' => $email,
            'rating' => (int) $data['rating'],
            'title' => filled($data['title'] ?? null) ? trim($data['title']) : null,
            'body' => trim($data['body']),
            'is_verified_purchase' => $matchingOrder !== null,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Thank you for your tasting note. Your review has been received and will appear once approved by our team.');
    }

    public function storeStockAlert(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $email = strtolower(trim($data['email']));

        StockAlert::firstOrCreate(
            [
                'product_variant_id' => (int) $data['product_variant_id'],
                'email' => $email,
                'notified_at' => null,
            ],
            [
                'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            ]
        );

        return back()->with('success', 'You are on the harvest waitlist. We will email you immediately when this pack size is restocked.');
    }

    /**
     * Collection-specific high-intent FAQs rendered on /collections/{slug}
     * and emitted as Google FAQPage JSON-LD rich results.
     */
    private function categoryFaqs(array $category): array
    {
        $slug = $category['slug'] ?? '';

        $map = [
            'shilajit-wellness' => [
                [
                    'q' => 'What is the difference between Himalayan Golden Shilajit and sun-cured Aftabi Shilajit?',
                    'a' => 'Aftabi Shilajit is slowly sun-dried in open high-altitude Baltistan air over several weeks, preserving traditional earthy aromatics, while Himalayan Golden Shilajit is refined from high-elevation Karakoram mineral veins for ultra-smooth resin clarity and potency.',
                ],
                [
                    'q' => 'How can I verify that SKARDU ORCHARDS Shilajit is 100% pure at home?',
                    'a' => 'Dissolve a pea-sized portion in lukewarm water or milk: genuine purified Shilajit dissolves completely into a clean amber-brown infusion with zero sandy sediment. It also softens between warm fingers and turns firm when chilled.',
                ],
                [
                    'q' => 'How is Shilajit packed and delivered across Pakistan?',
                    'a' => 'Every jar of resin, drops, capsules, or gummies is sealed in protective packaging and dispatched via insured courier (3–5 working days to Islamabad, Lahore, Karachi & nationwide) with Cash on Delivery and Bank Transfer / IBFT.',
                ],
            ],
            'dried-apricots' => [
                [
                    'q' => 'Why are authentic Skardu Halman & Marghulam apricots golden-amber instead of bright orange?',
                    'a' => 'Bright orange commercial apricots are gassed with sulfur dioxide. Our Baltistan apricots are cured purely in high-altitude Skardu sunlight with zero sulfur, sugar, or oil glazes—resulting in deep honey-amber and russet tones.',
                ],
                [
                    'q' => 'Which Baltistan dried apricot variety is sweetest?',
                    'a' => 'Halman Khubani is prized across Gilgit-Baltistan for its dense honeyed sweetness and tender chew, while Marghulam halves offer bright orchard aromatics with a balanced sweet-tart finish.',
                ],
                [
                    'q' => 'How should unsulfured dried apricots be stored in Pakistan’s summer heat?',
                    'a' => 'Keep sealed in a cool dry pantry during winter, and refrigerate in an airtight jar during humid summer or monsoon months in Karachi, Lahore, and Islamabad to preserve natural softness.',
                ],
            ],
            'walnuts' => [
                [
                    'q' => 'What makes Skardu paper-shell (Kaghazi) walnuts sweeter than regular walnuts?',
                    'a' => 'Grown above 2,400m in Khaplu, Kharmang, and Skardu with glacial snowmelt and cool alpine nights, Baltistan paper-shell walnuts yield pale amber halves rich in natural sweet oils without bitter tannin bite.',
                ],
                [
                    'q' => 'Are SKARDU ORCHARDS walnut kernels hand-cracked fresh?',
                    'a' => 'Yes. Whole walnuts are stored naturally in their shells and hand-cracked in small lots shortly before dispatch so delicate omega oils remain crisp and sweet.',
                ],
                [
                    'q' => 'Do you offer both whole in-shell walnuts and cracked walnut halves?',
                    'a' => 'Yes, our collection spans thin-shelled Kaghazi whole walnuts as well as hand-graded pale halves in 250g, 500g, and 1kg protective packs.',
                ],
            ],
            'mountain-nuts-seeds' => [
                [
                    'q' => 'Are your Kabuli & local Chalghoza pine nuts from the current harvest season?',
                    'a' => 'Yes. Every lot of Kabuli VIP Chalghoza, peeled pine nut kernels, Baltistan almonds (Badam Giri), pistachios, cashews, macadamia, and pecans is hand-graded in small seasonal batches for clean crunch.',
                ],
                [
                    'q' => 'What pack weights can I order for Chalghoza, almonds, and mountain seeds?',
                    'a' => 'Most mountain nuts and seeds are available in 250g, 500g, and 1kg aroma-sealed pouches, with complimentary Pakistan courier delivery on orders over PKR 6,000.',
                ],
                [
                    'q' => 'How do I keep shelled almonds, pine nuts, and pistachios crisp?',
                    'a' => 'Store shelled nuts and kernels airtight away from direct warmth; refrigeration during warm months locks in crunch and prevents natural nut oils from going rancid.',
                ],
            ],
            'oils-honey-preserves' => [
                [
                    'q' => 'Are SKARDU ORCHARDS apricot kernel, walnut, and sea buckthorn oils cold-pressed?',
                    'a' => 'Yes. Our Baltistan kernel and berry oils are mechanically cold-pressed in small batches without heat refining or hexane solvents to retain natural aroma and nutrients.',
                ],
                [
                    'q' => 'Why does pure raw Himalayan mountain honey sometimes crystallize in winter?',
                    'a' => 'Natural crystallization is a sign of authentic, unheated raw honey rich in mountain pollen. Simply place the sealed glass jar in warm (not boiling) water to return it to smooth liquid form.',
                ],
                [
                    'q' => 'How are glass oil and honey bottles protected during nationwide courier shipping?',
                    'a' => 'Each bottle is double-cushioned and sealed inside rigid dispatch boxes for safe nationwide delivery across Pakistan.',
                ],
            ],
            'teas-spices-botanicals' => [
                [
                    'q' => 'What is wild Tumburuk mountain tea from Baltistan?',
                    'a' => 'Tumburuk (wild Himalayan mountain thyme) grows naturally along high rocky slopes of Skardu and Baltistan, prized for its soothing herbal aroma and warming post-meal infusion.',
                ],
                [
                    'q' => 'How do I identify pure saffron (Zafran) threads?',
                    'a' => 'Steep 3–4 threads in warm water or milk: genuine saffron releases a luminous golden hue slowly over 10–15 minutes while the threads keep their crimson colour.',
                ],
                [
                    'q' => 'Are your mountain black cumin (Kala Zeera) and herbs whole or powdered?',
                    'a' => 'We pack whole shade-dried botanicals, wild mountain black cumin, lavender, and green cardamom so essential oils remain locked in until brewing or cooking.',
                ],
            ],
        ];

        if (isset($map[$slug])) {
            return $map[$slug];
        }

        return [
            [
                'q' => "Where are SKARDU ORCHARDS {$category['name']} sourced?",
                'a' => "Our {$category['name']} ({$category['local_name']}) are sourced directly from partner orchard families and small-batch producers across Skardu and Baltistan ({$category['elevation']}).",
            ],
            [
                'q' => "How should I store {$category['name']} for maximum freshness?",
                'a' => $category['storage_note'] ?: 'Keep sealed in a cool, dry cupboard away from humidity and direct sunlight.',
            ],
            [
                'q' => 'How fast is delivery across Pakistan and is Cash on Delivery available?',
                'a' => 'Orders arrive in 2–4 working days in Gilgit-Baltistan, 3–5 working days in Islamabad, Lahore & Karachi, and 4–7 days nationwide. Both Cash on Delivery (COD) and Bank Transfer / IBFT are supported, with free delivery over PKR 6,000.',
            ],
        ];
    }

    public function sitemap()
    {
        $categories = $this->catalog->getCategories();
        $products = $this->catalog->getProducts();
        $journalPosts = JournalPost::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->get();

        return response()
            ->view('sitemap', compact('categories', 'products', 'journalPosts'))
            ->header('Content-Type', 'application/xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
