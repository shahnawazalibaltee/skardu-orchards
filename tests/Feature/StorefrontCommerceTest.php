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
            '/admin/shipping-zones',
            '/admin/inquiries',
            '/admin/users',
            '/admin/newsletter-subscribers',
        ];

        foreach ($adminRoutes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertStatus(200, "Failed Filament route: {$url}");
        }
    }
}
