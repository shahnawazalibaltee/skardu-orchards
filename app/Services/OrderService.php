<?php

namespace App\Services;

use App\Mail\AdminNewOrderMail;
use App\Mail\OrderDeliveredMail;
use App\Mail\OrderDispatchedMail;
use App\Mail\OrderReceivedMail;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Atomic Order Fulfillment, Payment Verification & Inventory Service.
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

        $resolvedZoneCode = $validated['shipping_zone_code'];
        if ($resolvedZoneCode === 'gb' && ($validated['shipping_province'] ?? '') !== 'Gilgit-Baltistan') {
            $cityLower = strtolower(trim((string) ($validated['shipping_city'] ?? '')));
            $fallbackCode = in_array($cityLower, ['islamabad', 'rawalpindi', 'lahore', 'karachi'], true) ? 'major' : 'nationwide';
            if (ShippingZone::where('code', $fallbackCode)->where('is_active', true)->exists()) {
                $resolvedZoneCode = $fallbackCode;
            }
        }

        $zone = ShippingZone::query()
            ->where('code', $resolvedZoneCode)
            ->where('is_active', true)
            ->firstOrFail();

        $order = DB::transaction(function () use ($validated, $cart, $zone, $user) {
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
                    'custom_details' => $cartItem['custom_details'] ?? null,
                    'image_snapshot' => $variant->product->primary_image_url,
                    'unit_price_pkr' => $variant->price_pkr,
                    'quantity' => $cartItem['quantity'],
                    'line_total_pkr' => $lineTotal,
                ];
            }

            $shippingPkr = $zone->calculateRate($subtotal);
            $discountPkr = 0;
            $appliedCouponCode = null;
            $rawCoupon = $validated['coupon_code'] ?? $this->cartService->getAppliedCouponCode();

            if (filled($rawCoupon)) {
                $eval = app(CouponService::class)->evaluate($rawCoupon, $subtotal);
                if ($eval['valid'] && $eval['coupon']) {
                    $appliedCouponCode = $eval['code'];
                    $discountPkr = $eval['discount_pkr'];
                    if ($eval['free_shipping']) {
                        $shippingPkr = 0;
                    }
                    Coupon::where('id', $eval['coupon']->id)->increment('used_count');
                }
            }

            $paymentMethod = $validated['payment_method'];
            $isBank = $paymentMethod === 'bank_transfer';
            $resolvedUserId = $user?->id ?? User::where('email', $validated['customer_email'])->value('id');

            $order = Order::create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'user_id' => $resolvedUserId,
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
                'order_status' => Order::STATUS_PENDING,
                'gift_note' => $validated['gift_note'] ?? $cart['gift_note'] ?: null,
                'coupon_code' => $appliedCouponCode,
                'currency_code' => config('skardu.currency.code', 'PKR'),
                'subtotal_pkr' => $subtotal,
                'discount_pkr' => $discountPkr,
                'shipping_pkr' => $shippingPkr,
                'total_pkr' => max(0, $subtotal - $discountPkr) + $shippingPkr,
                'placed_at' => now(),
            ]);

            $order->items()->createMany($lineSnapshots);

            $order->statusLogs()->create([
                'user_id' => $resolvedUserId,
                'event_type' => 'order_placed',
                'from_status' => null,
                'to_status' => $order->order_status,
                'note' => 'Order placed via ' . ($isBank ? 'Direct Bank Transfer / IBFT / Raast' : 'Cash on Delivery (COD)') . ' — awaiting customer confirmation before packing',
            ]);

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

            return $order->load(['items', 'statusLogs']);
        });

        // Send branded confirmation email with 1-click verification link (never blocks checkout if SMTP is unconfigured)
        try {
            Mail::to($order->customer_email)->send(new OrderReceivedMail($order));
        } catch (\Throwable $e) {
            Log::warning("Order confirmation email could not be sent for {$order->order_number}: {$e->getMessage()}");
        }

        // Notify store admin desk immediately on every new order
        $adminEmail = trim((string) SettingService::get('contact_email', ''));
        if ($adminEmail !== '' && strcasecmp($adminEmail, $order->customer_email) !== 0) {
            try {
                Mail::to($adminEmail)->send(new AdminNewOrderMail($order));
            } catch (\Throwable $e) {
                Log::warning("Admin order alert email failed for {$order->order_number}: {$e->getMessage()}");
            }
        }

        return $order;
    }

    public function customerConfirm(Order $order): Order
    {
        if ($order->order_status !== Order::STATUS_PENDING) {
            return $order->fresh(['items', 'statusLogs']);
        }

        return $this->transitionStatus(
            $order,
            Order::STATUS_CONFIRMED,
            $order->user,
            'Customer confirmed order via 1-click verification link — approved for packing'
        );
    }

    public function transitionStatus(Order $order, string $newStatus, ?User $actor = null, ?string $note = null): Order
    {
        $oldStatus = $order->order_status;

        $updates = ['order_status' => $newStatus];
        if ($newStatus === Order::STATUS_DISPATCHED && !$order->dispatched_at) {
            $updates['dispatched_at'] = now();
        }
        if ($newStatus === Order::STATUS_DELIVERED && !$order->delivered_at) {
            $updates['delivered_at'] = now();
        }

        $order->update($updates);

        $order->statusLogs()->create([
            'user_id' => $actor?->id,
            'event_type' => 'status_change',
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'note' => $note ?: ('Order status updated to ' . (Order::orderStatusLabels()[$newStatus] ?? $newStatus)),
        ]);

        return $order->fresh(['items', 'statusLogs']);
    }

    public function dispatchOrder(Order $order, string $courierName, string $trackingNumber, ?User $actor = null, ?string $note = null): Order
    {
        $oldStatus = $order->order_status;

        $order->update([
            'order_status' => Order::STATUS_DISPATCHED,
            'courier_name' => $courierName,
            'tracking_number' => $trackingNumber,
            'dispatched_at' => now(),
        ]);

        $order->statusLogs()->create([
            'user_id' => $actor?->id,
            'event_type' => 'dispatch',
            'from_status' => $oldStatus,
            'to_status' => Order::STATUS_DISPATCHED,
            'note' => trim("Dispatched via {$courierName} · Tracking #{$trackingNumber}" . ($note ? " — {$note}" : '')),
        ]);

        $fresh = $order->fresh(['items', 'statusLogs']);

        try {
            Mail::to($fresh->customer_email)->send(new OrderDispatchedMail($fresh));
        } catch (\Throwable $e) {
            Log::warning("Dispatch email failed for {$fresh->order_number}: {$e->getMessage()}");
        }

        return $fresh;
    }

    public function recordPayment(Order $order, string $paymentStatus, ?User $actor = null, ?string $reference = null, ?string $note = null, bool $autoConfirmOrder = true): Order
    {
        $oldPayment = $order->payment_status;

        $updates = [
            'payment_status' => $paymentStatus,
            'payment_reference' => $reference ?: $order->payment_reference,
        ];

        if ($paymentStatus === Order::PAYMENT_PAID) {
            $updates['paid_at'] = now();
            if ($autoConfirmOrder && $order->order_status === Order::STATUS_PENDING) {
                $updates['order_status'] = Order::STATUS_CONFIRMED;
            }
        }

        $order->update($updates);

        $label = Order::paymentStatusLabels()[$paymentStatus] ?? $paymentStatus;
        $refText = $reference ? " (Ref: {$reference})" : '';
        $order->statusLogs()->create([
            'user_id' => $actor?->id,
            'event_type' => 'payment_update',
            'from_status' => $oldPayment,
            'to_status' => $paymentStatus,
            'note' => trim("Payment marked as {$label}{$refText}" . ($note ? " — {$note}" : '')),
        ]);

        return $order->fresh(['items', 'statusLogs']);
    }

    public function markDelivered(Order $order, ?User $actor = null, bool $markCodPaid = false, ?string $note = null): Order
    {
        $oldStatus = $order->order_status;
        $updates = [
            'order_status' => Order::STATUS_DELIVERED,
            'delivered_at' => now(),
        ];

        if ($markCodPaid && $order->payment_status !== Order::PAYMENT_PAID) {
            $updates['payment_status'] = Order::PAYMENT_PAID;
            $updates['paid_at'] = now();
        }

        $order->update($updates);

        $order->statusLogs()->create([
            'user_id' => $actor?->id,
            'event_type' => 'delivered',
            'from_status' => $oldStatus,
            'to_status' => Order::STATUS_DELIVERED,
            'note' => trim('Parcel delivered to customer' . ($markCodPaid ? ' & COD payment collected' : '') . ($note ? " — {$note}" : '')),
        ]);

        $fresh = $order->fresh(['items', 'statusLogs']);

        try {
            Mail::to($fresh->customer_email)->send(new OrderDeliveredMail($fresh));
        } catch (\Throwable $e) {
            Log::warning("Delivery email failed for {$fresh->order_number}: {$e->getMessage()}");
        }

        return $fresh;
    }

    public function cancelAndRestock(Order $order, ?User $actor = null, ?string $reason = null, bool $restock = true): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason, $restock) {
            $oldStatus = $order->order_status;
            if ($oldStatus === Order::STATUS_CANCELLED) {
                return $order;
            }

            if ($restock) {
                $order->load('items');
                foreach ($order->items as $item) {
                    if ($item->product_variant_id) {
                        ProductVariant::where('id', $item->product_variant_id)
                            ->increment('stock_quantity', $item->quantity);
                    }
                }
            }

            $order->update([
                'order_status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $order->statusLogs()->create([
                'user_id' => $actor?->id,
                'event_type' => 'cancelled',
                'from_status' => $oldStatus,
                'to_status' => Order::STATUS_CANCELLED,
                'note' => trim('Order cancelled' . ($restock ? ' (inventory restored)' : '') . ($reason ? " — {$reason}" : '')),
            ]);

            CatalogService::flushCache();

            return $order->fresh(['items', 'statusLogs']);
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
