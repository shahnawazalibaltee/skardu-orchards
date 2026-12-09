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
            'products' => $products,
            'initialCategory' => (string) $request->query('cat', 'all'),
            'initialQuery' => (string) $request->query('q', ''),
        ]);
    }

    public function category(string $slug): Response|RedirectResponse
    {
        $category = $this->catalog->findCategoryBySlug($slug);
        if (! $category && in_array(strtolower($slug), ['shilajit', 'salajeet', 'himalayan-shilajit'], true)) {
            return redirect('/collections/shilajit-wellness', 301);
        }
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
        $harvestOptions = collect($this->catalog->getProducts())
            ->filter(fn ($p) => in_array($p['category_slug'], $boxCategorySlugs, true))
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

        return Inertia::render('JournalShow', [
            'post' => $articleData,
            'relatedPosts' => $related,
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
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
