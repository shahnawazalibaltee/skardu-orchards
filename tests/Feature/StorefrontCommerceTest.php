<?php

namespace Tests\Feature;

use App\Mail\AdminNewInquiryMail;
use App\Mail\AdminNewOrderMail;
use App\Mail\BackInStockMail;
use App\Mail\OrderDeliveredMail;
use App\Mail\OrderDispatchedMail;
use App\Mail\OrderReceivedMail;
use App\Models\Coupon;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StorefrontCommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_public_storefront_and_editorial_pages_load_successfully(): void
    {
        $routes = [
            '/',
            '/shop',
            '/collections/dried-apricots',
            '/collections/walnuts',
            '/collections/dried-mulberries',
            '/collections/dried-cherries',
            '/collections/shilajit-wellness',
            '/collections/mountain-nuts-seeds',
            '/collections/dried-fruits-berries',
            '/collections/oils-honey-preserves',
            '/collections/teas-spices-botanicals',
            '/collections/artisan-bars-confections',
            '/products/whole-sun-dried-halman-apricots',
            '/products/shilajit-himalayan-golden-30g',
            '/products/pine-nut-chalghoza-kabuli-vip-1',
            '/products/white-kilawo-walnut-roll',
            '/gifts',
            '/build-a-box',
            '/journal',
            '/journal/why-unsulfured-baltistan-apricots-are-never-bright-orange',
            '/track-order',
            '/our-story',
            '/our-origin',
            '/our-process',
            '/quality-sourcing',
            '/wholesale',
            '/contact',
            '/faqs',
            '/shipping-returns',
            '/privacy-policy',
            '/terms',
            '/cart',
            '/checkout',
            '/account',
            '/sitemap.xml',
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertStatus(200, "Failed route: {$url}");
        }
    }

    public function test_cart_checkout_deducts_inventory_and_creates_order_confirmation(): void
    {
        $variant = ProductVariant::where('sku', 'SO-APR-500')->firstOrFail();
        $startingStock = $variant->stock_quantity;

        // Add 2 pouches to server-side cart
        $this->post('/cart/items', [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        // Place checkout order via Cash on Delivery
        $response = $this->post('/checkout', [
            'customer_name' => 'Amina Balti',
            'customer_email' => 'amina@example.com',
            'customer_phone' => '+92 300 1234567',
            'shipping_address' => 'House 14, Street 9, F-7/2',
            'shipping_city' => 'Islamabad',
            'shipping_province' => 'Islamabad Capital Territory',
            'shipping_postal_code' => '44000',
            'shipping_zone_code' => 'major',
            'payment_method' => 'cod',
            'gift_note' => 'Warm wishes from Skardu',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.confirmation', ['orderNumber' => $order->order_number]));

        $this->assertEquals(2750 * 2, $order->subtotal_pkr);
        $this->assertEquals(350, $order->shipping_pkr);
        $this->assertEquals(5850, $order->total_pkr);
        $this->assertEquals($startingStock - 2, $variant->fresh()->stock_quantity);

        // Guest who placed the order can view their confirmation receipt
        $this->get(route('orders.confirmation', ['orderNumber' => $order->order_number]))
            ->assertStatus(200);

        // New COD order starts as pending verification before packing
        $this->assertEquals(Order::STATUS_PENDING, $order->order_status);
        $this->assertStringContainsString($order->order_number, (string) $order->whatsappConfirmationUrl());

        // Customer opens 1-click signed verification link and confirms order for packing
        $this->get($order->verificationUrl())->assertStatus(200);
        $confirmUrl = \Illuminate\Support\Facades\URL::signedRoute('orders.verify.confirm', ['orderNumber' => $order->order_number]);
        $this->post($confirmUrl)->assertRedirect();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->order_status);
    }

    public function test_inquiries_and_newsletter_persist_to_database(): void
    {
        $this->post('/inquiries', [
            'type' => 'wholesale',
            'name' => 'Tariq Khan',
            'organization' => 'Mountain Tea House',
            'email' => 'tariq@mountaintea.pk',
            'location' => 'Lahore, Pakistan',
            'topic' => 'Specialty Retail / Concept Store',
            'message' => 'Requesting 20kg seasonal Halman apricots and walnut halves.',
        ])->assertRedirect();

        $this->assertEquals(1, Inquiry::where('type', 'wholesale')->count());

        $this->post('/newsletter', [
            'email' => 'collector@skardu.pk',
        ])->assertRedirect();

        $this->assertEquals(1, NewsletterSubscriber::where('email', 'collector@skardu.pk')->count());
    }

    public function test_customer_registration_and_filament_admin_access_control(): void
    {
        // Guest redirected from /admin to /admin/login
        $this->get('/admin')->assertRedirect('/admin/login');

        // Register a standard customer
        $this->post('/register', [
            'name' => 'Zainab Ali',
            'email' => 'zainab@example.com',
            'phone' => '+92 321 5550000',
            'password' => 'Harvest2026!',
            'password_confirmation' => 'Harvest2026!',
        ])->assertRedirect(route('account.index'));

        // Non-admin customer blocked from Filament admin
        $this->get('/admin')->assertStatus(403);
    }

    public function test_admin_can_access_filament_dashboard_and_all_resources(): void
    {
        $admin = User::where('email', 'admin@skarduorchards.com')->firstOrFail();

        $adminRoutes = [
            '/admin',
            '/admin/categories',
            '/admin/products',
            '/admin/orders',
            '/admin/orders?tab=pending',
            '/admin/orders?tab=confirmed',
            '/admin/orders?tab=packing',
            '/admin/orders?tab=dispatched',
            '/admin/orders?tab=delivered',
            '/admin/orders?tab=unpaid',
            '/admin/orders?tab=cancelled',
            '/admin/shipping-zones',
            '/admin/inquiries',
            '/admin/users',
            "/admin/users/{$admin->id}/edit",
            '/admin/newsletter-subscribers',
            '/admin/store-settings',
            '/admin/coupons',
            '/admin/product-reviews',
            '/admin/journal-posts',
            '/admin/stock-alerts',
        ];

        foreach ($adminRoutes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertStatus(200, "Failed Filament route: {$url}");
        }
    }

    public function test_admin_order_fulfillment_lifecycle_invoice_and_cancel_restock(): void
    {
        $admin = User::where('email', 'admin@skarduorchards.com')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SO-WAL-500')->firstOrFail();
        $initialStock = $variant->stock_quantity;

        // Place order via bank transfer
        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 3]);
        $this->post('/checkout', [
            'customer_name' => 'Bilal Hassan',
            'customer_email' => 'bilal@example.com',
            'customer_phone' => '+92 333 1112223',
            'shipping_address' => 'Street 5, Gulberg III',
            'shipping_city' => 'Lahore',
            'shipping_province' => 'Punjab',
            'shipping_zone_code' => 'major',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertEquals($initialStock - 3, $variant->fresh()->stock_quantity);
        $this->assertEquals(Order::PAYMENT_AWAITING_VERIFICATION, $order->payment_status);

        $orderService = app(\App\Services\OrderService::class);

        // 1. Verify Bank / IBFT Payment -> auto-confirms order
        $order = $orderService->recordPayment($order, Order::PAYMENT_PAID, $admin, 'IBFT-909112');
        $this->assertEquals(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->order_status);

        // 2. Dispatch with Courier & Tracking
        $order = $orderService->dispatchOrder($order, 'TCS', '77401928371', $admin);
        $this->assertEquals(Order::STATUS_DISPATCHED, $order->order_status);
        $this->assertEquals('77401928371', $order->tracking_number);

        // 3. Admin can update Store Settings dynamically and see them on printable invoice
        \App\Services\SettingService::setMany([
            'contact_email' => 'care@skarduorchards.com',
            'phone' => '+92 349 5362692',
        ]);
        $this->actingAs($admin)->get(route('admin.orders.invoice', $order))
            ->assertStatus(200)
            ->assertSee('care@skarduorchards.com')
            ->assertSee('+92 349 5362692');
        $this->actingAs($admin)->get("/admin/orders/{$order->id}/edit")->assertStatus(200);

        // 4. Cancel & Restock restores deducted inventory atomically
        $order = $orderService->cancelAndRestock($order, $admin, 'Customer requested cancellation', true);
        $this->assertEquals(Order::STATUS_CANCELLED, $order->order_status);
        $this->assertEquals($initialStock, $variant->fresh()->stock_quantity);
        $this->assertGreaterThanOrEqual(4, $order->statusLogs()->count());
    }

    public function test_server_rendered_seo_meta_open_graph_json_ld_and_image_sitemap(): void
    {
        // Product page raw SSR HTML contains canonical, hreflang, preload, OG product tags, and full Google Merchant Product + BreadcrumbList JSON-LD
        $productHtml = $this->get('/products/whole-sun-dried-halman-apricots')
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('<link rel="canonical"', $productHtml);
        $this->assertStringContainsString('hreflang="en-PK"', $productHtml);
        $this->assertStringContainsString('rel="preload" as="image"', $productHtml);
        $this->assertStringContainsString('property="og:image"', $productHtml);
        $this->assertStringContainsString('property="product:price:amount" content="1450"', $productHtml);
        $this->assertStringContainsString('"@type":"Product"', $productHtml);
        $this->assertStringContainsString('"shippingRate"', $productHtml);
        $this->assertStringContainsString('"hasMerchantReturnPolicy"', $productHtml);
        $this->assertStringContainsString('"priceValidUntil"', $productHtml);
        $this->assertStringContainsString('"OnlineStore"', $productHtml);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $productHtml);
        $this->assertStringContainsString('https://schema.org/InStock', $productHtml);

        // Collection page emits CollectionPage + FAQPage rich result JSON-LD
        $collectionHtml = $this->get('/collections/shilajit-wellness')->assertStatus(200)->getContent();
        $this->assertStringContainsString('"@type":"CollectionPage"', $collectionHtml);
        $this->assertStringContainsString('"@type":"FAQPage"', $collectionHtml);

        // Google Search Console verification tag emits when configured in Store Settings
        \App\Services\SettingService::setMany(['google_site_verification' => 'test-gsc-token-2026']);
        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringContainsString('name="google-site-verification" content="test-gsc-token-2026"', $homeHtml);

        // FAQ page emits FAQPage rich result JSON-LD
        $faqHtml = $this->get('/faqs')->assertStatus(200)->getContent();
        $this->assertStringContainsString('"@type":"FAQPage"', $faqHtml);

        // Transactional checkout/cart routes emit noindex
        $checkoutHtml = $this->get('/checkout')->assertStatus(200)->getContent();
        $this->assertStringContainsString('content="noindex, nofollow"', $checkoutHtml);

        // XML Sitemap includes Google Image Sitemap namespace, product images, and Orchard Journal SEO guides
        $sitemap = $this->get('/sitemap.xml')->assertStatus(200)->getContent();
        $this->assertStringContainsString('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"', $sitemap);
        $this->assertStringContainsString('<image:loc>', $sitemap);
        $this->assertStringContainsString('/products/whole-sun-dried-halman-apricots', $sitemap);
        $this->assertStringContainsString('/journal/why-unsulfured-baltistan-apricots-are-never-bright-orange', $sitemap);
        $this->assertStringContainsString('/journal/pure-himalayan-shilajit-skardu-purity-guide-pakistan', $sitemap);

        // Journal article emits Article JSON-LD
        $articleHtml = $this->get('/journal/pure-himalayan-shilajit-skardu-purity-guide-pakistan')
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('"@type":"Article"', $articleHtml);

        // Canonical URL helper strips www. so SEO authority never splits across www vs non-www
        $this->assertEquals(
            'https://skarduorchards.com/collections/dried-apricots',
            \App\Services\SeoService::stripWww('https://www.skarduorchards.com/collections/dried-apricots')
        );
    }

    public function test_promo_codes_custom_gift_box_and_public_order_tracking(): void
    {
        $boxVariant = ProductVariant::where('sku', 'SO-BOX-4C')->firstOrFail();

        // Compose bespoke 4-compartment gift chest via /cart/custom-box
        $this->post('/cart/custom-box', [
            'variant_id' => $boxVariant->id,
            'selections' => [
                'Whole Sun-Dried Halman Apricots',
                'Hand-Cracked Mountain Walnuts',
                'Sun-Dried White Mulberries',
                'Sun-Dried Baltistan Sour Cherries',
            ],
            'gift_note' => 'Eid Mubarak from Skardu',
        ])->assertRedirect(route('cart.index'));

        // Apply seeded WELCOME10 promo code (10% off 7,200 = 720 PKR discount)
        $this->post('/cart/coupon', ['code' => 'welcome10'])->assertRedirect();

        $this->post('/checkout', [
            'customer_name' => 'Salman Balti',
            'customer_email' => 'salman@example.com',
            'customer_phone' => '+92 345 9876543',
            'shipping_address' => 'House 8, Sector F-8/3',
            'shipping_city' => 'Islamabad',
            'shipping_province' => 'Islamabad Capital Territory',
            'shipping_zone_code' => 'major',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::with('items')->latest('id')->firstOrFail();
        $this->assertEquals('WELCOME10', $order->coupon_code);
        $this->assertEquals(720, $order->discount_pkr);
        $this->assertEquals(7200, $order->subtotal_pkr);
        $this->assertEquals(0, $order->shipping_pkr); // Over PKR 6,000 complimentary
        $this->assertEquals(6480, $order->total_pkr);
        $this->assertEquals(1, Coupon::where('code', 'WELCOME10')->value('used_count'));
        $this->assertStringContainsString('Whole Sun-Dried Halman Apricots', (string) $order->items->first()->custom_details);

        // Public self-service order tracking verifies by Order # + local phone format
        $this->post('/track-order', [
            'order_number' => $order->order_number,
            'contact' => '0345-9876543',
        ])->assertStatus(200)->assertSee($order->order_number);

        // Wrong email/phone does not expose order data
        $this->post('/track-order', [
            'order_number' => $order->order_number,
            'contact' => 'wrong@example.com',
        ])->assertStatus(200)->assertSee('could not find an order');
    }

    public function test_verified_reviews_google_rating_schema_and_automated_fulfillment_and_restock_emails(): void
    {
        Mail::fake();

        $product = Product::where('slug', 'whole-sun-dried-halman-apricots')->firstOrFail();
        $variant = ProductVariant::where('sku', 'SO-APR-250')->firstOrFail();

        // Submit review (pending moderation by default -> no AggregateRating emitted yet)
        $this->post("/products/{$product->slug}/reviews", [
            'reviewer_name' => 'Farah Javed',
            'reviewer_city' => 'Lahore',
            'reviewer_email' => 'farah@example.com',
            'rating' => 5,
            'title' => 'Pure Baltistan honey sweetness',
            'body' => 'Genuinely unsulfured, clean caramel notes, and arrived sealed fresh.',
        ])->assertRedirect();

        $review = ProductReview::firstOrFail();
        $this->assertFalse($review->is_approved);
        $htmlBefore = $this->get("/products/{$product->slug}")->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('"aggregateRating"', $htmlBefore);

        // Approve review -> emits Google AggregateRating & Review JSON-LD automatically
        $review->update(['is_approved' => true]);
        $htmlAfter = $this->get("/products/{$product->slug}")->assertStatus(200)->getContent();
        $this->assertStringContainsString('"aggregateRating"', $htmlAfter);
        $this->assertStringContainsString('Pure Baltistan honey sweetness', $htmlAfter);

        // Automated Dispatch & Delivery emails
        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->post('/checkout', [
            'customer_name' => 'Farah Javed',
            'customer_email' => 'farah@example.com',
            'customer_phone' => '+92 301 2223344',
            'shipping_address' => '12 Main Blvd, DHA Phase 5',
            'shipping_city' => 'Lahore',
            'shipping_province' => 'Punjab',
            'shipping_zone_code' => 'major',
            'payment_method' => 'cod',
        ]);

        $order = Order::latest('id')->firstOrFail();
        $orderService = app(\App\Services\OrderService::class);
        $admin = User::where('email', 'admin@skarduorchards.com')->firstOrFail();

        $orderService->dispatchOrder($order, 'TCS', 'TCS-99887766', $admin);
        Mail::assertSent(OrderDispatchedMail::class, fn ($m) => $m->hasTo('farah@example.com'));

        $orderService->markDelivered($order->fresh(), $admin, true);
        Mail::assertSent(OrderDeliveredMail::class, fn ($m) => $m->hasTo('farah@example.com'));

        // Automated Back-in-Stock email when variant goes from 0 -> > 0
        $variant->update(['stock_quantity' => 0]);
        $this->post('/stock-alerts', [
            'product_variant_id' => $variant->id,
            'email' => 'waitlist@example.com',
            'phone' => '+92 300 7778899',
        ])->assertRedirect();

        $this->assertEquals(1, StockAlert::where('email', 'waitlist@example.com')->whereNull('notified_at')->count());

        $variant->update(['stock_quantity' => 25]);
        Mail::assertSent(BackInStockMail::class, fn ($m) => $m->hasTo('waitlist@example.com'));
        $this->assertNotNull(StockAlert::where('email', 'waitlist@example.com')->value('notified_at'));
    }

    public function test_rate_list_catalog_imports_all_98_items_with_exact_40_percent_markup(): void
    {
        // 13 core harvests + 1 bespoke gift chest + 98 rate-list items = 112 products
        $this->assertGreaterThanOrEqual(112, Product::count());

        // Bulk 1kg item: Sr.#1 Apricot Soft (1400 + 40% = 1960; 500g = 980; 250g = 490)
        $this->assertEquals(490, ProductVariant::where('sku', 'SO-RL01-250')->value('price_pkr'));
        $this->assertEquals(980, ProductVariant::where('sku', 'SO-RL01-500')->value('price_pkr'));
        $this->assertEquals(1960, ProductVariant::where('sku', 'SO-RL01-1000')->value('price_pkr'));

        // Exact unit item: Sr.#46 Shilajit 30g (5000 + 40% = 7000)
        $this->assertEquals(7000, ProductVariant::where('sku', 'SO-RL46-UNIT')->value('price_pkr'));

        // Exact unit item: Sr.#68 Energy Bars Mulberry (190 + 40% = 266)
        $this->assertEquals(266, ProductVariant::where('sku', 'SO-RL68-UNIT')->value('price_pkr'));

        // Bulk 1kg item: Sr.#97 Pistachio (5200 + 40% = 7280)
        $this->assertEquals(7280, ProductVariant::where('sku', 'SO-RL97-1000')->value('price_pkr'));
        $this->assertEquals(1820, ProductVariant::where('sku', 'SO-RL97-250')->value('price_pkr'));

        // Legacy/manual duplicate 'shilajit' category consolidates cleanly into 'shilajit-wellness' without losing products
        $dupCat = \App\Models\Category::create([
            'slug' => 'shilajit',
            'name' => 'Shilajit',
            'local_name' => 'Salajeet',
            'harvest_window' => 'Summer',
            'elevation' => '3,500m',
            'tagline' => 'Pure Himalayan Shilajit resin.',
            'editorial_intro' => 'Pure Himalayan Shilajit resin.',
            'storage_note' => 'Keep sealed.',
            'image_path' => 'assets/images/prod-shilajit-golden.jpg',
            'image_alt' => 'Shilajit resin',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $customProd = Product::create([
            'category_id' => $dupCat->id,
            'slug' => 'custom-admin-shilajit-resin',
            'name' => 'Custom Admin Shilajit Resin',
            'origin' => 'Skardu High Rock',
            'tasting_notes' => 'Mineral resin',
            'short_description' => 'Admin uploaded Shilajit lot.',
            'full_description' => 'Admin uploaded Shilajit lot.',
            'primary_image' => 'assets/images/prod-shilajit-golden.jpg',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->seed(\Database\Seeders\RateListCatalogSeeder::class);

        $this->assertNull(\App\Models\Category::where('slug', 'shilajit')->first());
        $canonicalId = \App\Models\Category::where('slug', 'shilajit-wellness')->value('id');
        $this->assertEquals($canonicalId, $customProd->fresh()->category_id);

        // Legacy URL /collections/shilajit 301-redirects to /collections/shilajit-wellness
        $this->get('/collections/shilajit')->assertRedirect('/collections/shilajit-wellness');
    }

    public function test_admin_alerts_margin_cap_shipping_zone_guard_and_password_reset(): void
    {
        Mail::fake();

        // 1. Admin inquiry alert email fires to trade_email on wholesale inquiry
        $this->post('/inquiries', [
            'type' => 'wholesale',
            'name' => 'Kamran Merchant',
            'organization' => 'Karachi Fine Foods',
            'email' => 'kamran@example.com',
            'message' => 'Requesting 50kg Halman apricots and 20 corporate Eid boxes.',
        ])->assertRedirect();
        Mail::assertSent(AdminNewInquiryMail::class);

        // 2. Non-GB customer submitting 'gb' shipping zone is auto-corrected to 'major' (Karachi) and admin gets order alert
        $variant = ProductVariant::where('sku', 'SO-APR-250')->firstOrFail();
        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->post('/checkout', [
            'customer_name' => 'Sana Tariq',
            'customer_email' => 'sana@example.com',
            'customer_phone' => '+92 321 9876543',
            'shipping_address' => 'Plot 9, Clifton Block 4',
            'shipping_city' => 'Karachi',
            'shipping_province' => 'Sindh',
            'shipping_zone_code' => 'gb',
            'payment_method' => 'bank_transfer',
            'gift_note' => 'Eid Greetings',
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertEquals('major', $order->shipping_zone_code);
        $this->assertEquals(350, $order->shipping_pkr);
        Mail::assertSent(OrderReceivedMail::class, fn ($m) => $m->hasTo('sana@example.com'));
        Mail::assertSent(AdminNewOrderMail::class);

        // 3. Build-a-Box excludes ultra-high-cost Kabuli VIP Chalghoza (> PKR 6,500/kg) from harvestOptions to protect box margins
        $buildBoxResp = $this->get('/build-a-box')->assertStatus(200);
        $inertiaData = $buildBoxResp->viewData('page')['props']['harvestOptions'] ?? [];
        $optionSlugs = array_column($inertiaData, 'slug');
        $this->assertContains('whole-sun-dried-halman-apricots', $optionSlugs);
        $this->assertNotContains('pine-nut-chalghoza-kabuli-vip-1', $optionSlugs);

        // 4. Customer Forgot Password flow responds cleanly
        $this->post('/forgot-password', ['email' => 'sana@example.com'])->assertRedirect();
        $this->get('/reset-password/sample-token?email=sana@example.com')->assertStatus(200);
    }
}
