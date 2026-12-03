<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Support\Facades\Session;

/**
 * Authoritative Server-Side Cart Service.
 * Supports pack variants, promo/coupon codes, custom Build-Your-Own Gift Box notes,
 * and smart harvest pairing recommendations.
 */
class CartService
{
    private const SESSION_KEY = 'skardu_cart_items';
    private const NOTE_KEY = 'skardu_cart_gift_note';
    private const COUPON_KEY = 'skardu_cart_coupon_code';
    private const CUSTOM_DETAILS_KEY = 'skardu_cart_custom_details';

    public function add(int $variantId, int $quantity = 1, ?string $customDetails = null): array
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->where('id', $variantId)
            ->where('is_active', true)
            ->firstOrFail();

        $items = Session::get(self::SESSION_KEY, []);
        $currentQty = (int) ($items[$variantId] ?? 0);
        $desiredQty = max(1, $currentQty + $quantity);
        $cappedQty = min($desiredQty, max(1, $variant->stock_quantity));

        if ($variant->stock_quantity <= 0) {
            throw new \RuntimeException("{$variant->product->name} ({$variant->weight_label}) is currently out of stock.");
        }

        $items[$variantId] = $cappedQty;
        Session::put(self::SESSION_KEY, $items);

        if ($customDetails !== null && trim($customDetails) !== '') {
            $details = Session::get(self::CUSTOM_DETAILS_KEY, []);
            $details[$variantId] = mb_substr(trim($customDetails), 0, 500);
            Session::put(self::CUSTOM_DETAILS_KEY, $details);
        }

        return $this->getSnapshot();
    }

    public function updateQuantity(int $variantId, int $quantity): array
    {
        $items = Session::get(self::SESSION_KEY, []);

        if ($quantity <= 0) {
            unset($items[$variantId]);
            $details = Session::get(self::CUSTOM_DETAILS_KEY, []);
            unset($details[$variantId]);
            Session::put(self::CUSTOM_DETAILS_KEY, $details);
        } else {
            $variant = ProductVariant::find($variantId);
            if ($variant && $variant->isInStock()) {
                $items[$variantId] = min($quantity, $variant->stock_quantity);
            } else {
                unset($items[$variantId]);
            }
        }

        Session::put(self::SESSION_KEY, $items);
        return $this->getSnapshot();
    }

    public function remove(int $variantId): array
    {
        $items = Session::get(self::SESSION_KEY, []);
        unset($items[$variantId]);
        Session::put(self::SESSION_KEY, $items);

        $details = Session::get(self::CUSTOM_DETAILS_KEY, []);
        unset($details[$variantId]);
        Session::put(self::CUSTOM_DETAILS_KEY, $details);

        return $this->getSnapshot();
    }

    public function setGiftNote(?string $note): void
    {
        Session::put(self::NOTE_KEY, mb_substr(trim((string) $note), 0, 240));
    }

    public function applyCoupon(string $code): array
    {
        $snapshot = $this->getSnapshot();
        $result = app(CouponService::class)->evaluate($code, $snapshot['subtotal']);

        if ($result['valid']) {
            Session::put(self::COUPON_KEY, $result['code']);
        }

        return $result;
    }

    public function removeCoupon(): void
    {
        Session::forget(self::COUPON_KEY);
    }

    public function getAppliedCouponCode(): ?string
    {
        $code = Session::get(self::COUPON_KEY);
        return filled($code) ? (string) $code : null;
    }

    public function clear(): void
    {
        Session::forget([
            self::SESSION_KEY,
            self::NOTE_KEY,
            self::COUPON_KEY,
            self::CUSTOM_DETAILS_KEY,
        ]);
    }

    public function getSnapshot(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        $threshold = (int) SettingService::get('free_shipping_threshold_pkr', 6000);

        if (empty($raw)) {
            return [
                'items' => [],
                'count' => 0,
                'subtotal' => 0,
                'coupon_code' => null,
                'discount_pkr' => 0,
                'free_shipping_coupon' => false,
                'gift_note' => (string) Session::get(self::NOTE_KEY, ''),
                'free_shipping_threshold' => $threshold,
                'pairings' => [],
            ];
        }

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', array_keys($raw))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $customDetails = Session::get(self::CUSTOM_DETAILS_KEY, []);
        $items = [];
        $count = 0;
        $subtotal = 0;
        $cleaned = [];
        $inCartProductIds = [];

        foreach ($raw as $variantId => $qty) {
            /** @var ProductVariant|null $variant */
            $variant = $variants->get((int) $variantId);
            if (!$variant || !$variant->product || !$variant->isInStock()) {
                continue;
            }
            $safeQty = min(max(1, (int) $qty), $variant->stock_quantity);
            $cleaned[$variant->id] = $safeQty;
            $lineTotal = $variant->price_pkr * $safeQty;
            $count += $safeQty;
            $subtotal += $lineTotal;
            $inCartProductIds[] = $variant->product_id;

            $items[] = [
                'variant_id' => $variant->id,
                'product_id' => $variant->product_id,
                'slug' => $variant->product->slug,
                'sku' => $variant->sku,
                'name' => $variant->product->name,
                'weight' => $variant->weight_label,
                'origin' => $variant->product->origin,
                'custom_details' => $customDetails[$variant->id] ?? null,
                'image' => $variant->product->primary_image_url,
                'unit_price' => $variant->price_pkr,
                'quantity' => $safeQty,
                'stock' => $variant->stock_quantity,
                'line_total' => $lineTotal,
            ];
        }

        if ($cleaned !== $raw) {
            Session::put(self::SESSION_KEY, $cleaned);
        }

        $couponCode = null;
        $discountPkr = 0;
        $freeShippingCoupon = false;
        $storedCode = $this->getAppliedCouponCode();

        if ($storedCode && $subtotal > 0) {
            $eval = app(CouponService::class)->evaluate($storedCode, $subtotal);
            if ($eval['valid']) {
                $couponCode = $eval['code'];
                $discountPkr = $eval['discount_pkr'];
                $freeShippingCoupon = $eval['free_shipping'];
            } else {
                Session::forget(self::COUPON_KEY);
            }
        }

        // Smart 1-click pairing suggestions (featured/high-affinity lots not currently in bag)
        $pairings = [];
        try {
            $catalogProducts = app(CatalogService::class)->getProducts();
            foreach ($catalogProducts as $p) {
                if (in_array($p['id'], $inCartProductIds, true)) {
                    continue;
                }
                $firstVariant = collect($p['variants'])->first(fn ($v) => !empty($v['in_stock']));
                if (!$firstVariant) {
                    continue;
                }
                if ($p['category_slug'] === 'gift-collections') {
                    continue;
                }
                $pairings[] = [
                    'product_id' => $p['id'],
                    'variant_id' => $firstVariant['id'],
                    'slug' => $p['slug'],
                    'name' => $p['name'],
                    'weight' => $firstVariant['weight'],
                    'price' => $firstVariant['price'],
                    'image' => $p['image'],
                ];
                if (count($pairings) >= 2) {
                    break;
                }
            }
        } catch (\Throwable) {
            $pairings = [];
        }

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'coupon_code' => $couponCode,
            'discount_pkr' => $discountPkr,
            'free_shipping_coupon' => $freeShippingCoupon,
            'gift_note' => (string) Session::get(self::NOTE_KEY, ''),
            'free_shipping_threshold' => $threshold,
            'pairings' => $pairings,
        ];
    }
}
