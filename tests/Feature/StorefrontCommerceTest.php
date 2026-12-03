<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            '/products/whole-sun-dried-halman-apricots',
            '/gifts',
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
        // Product page raw SSR HTML contains canonical, OG product tags, and Product + BreadcrumbList JSON-LD
        $productHtml = $this->get('/products/whole-sun-dried-halman-apricots')
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('<link rel="canonical"', $productHtml);
        $this->assertStringContainsString('property="og:image"', $productHtml);
        $this->assertStringContainsString('property="product:price:amount" content="1450"', $productHtml);
        $this->assertStringContainsString('"@type":"Product"', $productHtml);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $productHtml);
        $this->assertStringContainsString('https://schema.org/InStock', $productHtml);

        // FAQ page emits FAQPage rich result JSON-LD
        $faqHtml = $this->get('/faqs')->assertStatus(200)->getContent();
        $this->assertStringContainsString('"@type":"FAQPage"', $faqHtml);

        // Transactional checkout/cart routes emit noindex
        $checkoutHtml = $this->get('/checkout')->assertStatus(200)->getContent();
        $this->assertStringContainsString('content="noindex, nofollow"', $checkoutHtml);

        // XML Sitemap includes Google Image Sitemap namespace and product images
        $sitemap = $this->get('/sitemap.xml')->assertStatus(200)->getContent();
        $this->assertStringContainsString('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"', $sitemap);
        $this->assertStringContainsString('<image:loc>', $sitemap);
        $this->assertStringContainsString('/products/whole-sun-dried-halman-apricots', $sitemap);
    }
}
