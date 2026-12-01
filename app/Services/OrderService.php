<?php

namespace App\Services;

use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Atomic Order Fulfillment & Inventory Deduction Service.
 * Locks inventory rows inside a DB transaction, prevents overselling,
 * creates immutable order snapshots, and clears the cart cleanly.
 */
class OrderService
{
    public function __construct(private readonly CartService $cartService) {}

    public function placeOrder(array $validated, ?User $user = null): Order
    {
        $cart = $this->cartService->getSnapshot();
        if (empty($cart['items'])) {
            throw ValidationException::withMessages([
                'cart' => 'Your shopping bag is empty. Please add a harvest lot before checking out.',
            ]);
        }

        $zone = ShippingZone::query()
            ->where('code', $validated['shipping_zone_code'])
            ->where('is_active', true)
            ->firstOrFail();

        return DB::transaction(function () use ($validated, $cart, $zone, $user) {
            $subtotal = 0;
            $lineSnapshots = [];

            foreach ($cart['items'] as $cartItem) {
                /** @var ProductVariant|null $variant */
                $variant = ProductVariant::query()
                    ->with('product')
                    ->where('id', $cartItem['variant_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$variant || !$variant->is_active || $variant->stock_quantity < $cartItem['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => "Insufficient stock for {$cartItem['name']} ({$cartItem['weight']}). Please review your bag.",
                    ]);
                }

                $variant->decrement('stock_quantity', $cartItem['quantity']);

                $lineTotal = $variant->price_pkr * $cartItem['quantity'];
                $subtotal += $lineTotal;

                $lineSnapshots[] = [
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'product_slug' => $variant->product->slug,
                    'sku' => $variant->sku,
                    'weight_label' => $variant->weight_label,
                    'origin_snapshot' => $variant->product->origin,
                    'image_snapshot' => $variant->product->primary_image_url,
                    'unit_price_pkr' => $variant->price_pkr,
                    'quantity' => $cartItem['quantity'],
                    'line_total_pkr' => $lineTotal,
                ];
            }

            $shippingPkr = $zone->calculateRate($subtotal);
            $paymentMethod = $validated['payment_method'];
            $isBank = $paymentMethod === 'bank_transfer';

            $order = Order::create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'user_id' => $user?->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'shipping_address' => $validated['shipping_address'],
                'shipping_city' => $validated['shipping_city'],
                'shipping_province' => $validated['shipping_province'],
                'shipping_postal_code' => $validated['shipping_postal_code'] ?? null,
                'shipping_zone_code' => $zone->code,
                'shipping_zone_label' => $zone->name,
                'payment_method' => $paymentMethod,
                'payment_status' => $isBank ? Order::PAYMENT_AWAITING_VERIFICATION : Order::PAYMENT_PENDING,
                'order_status' => $isBank ? Order::STATUS_PENDING : Order::STATUS_CONFIRMED,
                'gift_note' => $validated['gift_note'] ?? $cart['gift_note'] ?: null,
                'currency_code' => config('skardu.currency.code', 'PKR'),
                'subtotal_pkr' => $subtotal,
                'shipping_pkr' => $shippingPkr,
                'total_pkr' => $subtotal + $shippingPkr,
                'placed_at' => now(),
            ]);

            $order->items()->createMany($lineSnapshots);

            // Persist delivery address for authenticated customer if new
            if ($user) {
                $exists = $user->addresses()
                    ->where('address_line', $validated['shipping_address'])
                    ->where('city', $validated['shipping_city'])
                    ->exists();
                if (!$exists) {
                    CustomerAddress::create([
                        'user_id' => $user->id,
                        'label' => $validated['shipping_city'] . ' Address',
                        'recipient_name' => $validated['customer_name'],
                        'phone' => $validated['customer_phone'],
                        'address_line' => $validated['shipping_address'],
                        'city' => $validated['shipping_city'],
                        'province' => $validated['shipping_province'],
                        'postal_code' => $validated['shipping_postal_code'] ?? null,
                        'is_default' => $user->addresses()->count() === 0,
                    ]);
                }
            }

            $this->cartService->clear();
            CatalogService::flushCache();

            return $order->load('items');
        });
    }

    private function generateUniqueOrderNumber(): string
    {
        $year = now()->format('Y');
        do {
            $candidate = 'SO-' . $year . '-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::where('order_number', $candidate)->exists());

        return $candidate;
    }
}
