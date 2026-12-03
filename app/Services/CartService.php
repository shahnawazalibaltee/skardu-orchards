<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Support\Facades\Session;

/**
 * Authoritative Server-Side Cart Service.
 * Stores only [variant_id => quantity] in the Laravel session (Redis-backed when configured)
 * and recomputes every price, weight, and live inventory check directly from MySQL.
 */
class CartService
{
    private const SESSION_KEY = 'skardu_cart_items';
    private const NOTE_KEY = 'skardu_cart_gift_note';

    public function add(int $variantId, int $quantity = 1): array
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

        return $this->getSnapshot();
    }

    public function updateQuantity(int $variantId, int $quantity): array
    {
        $items = Session::get(self::SESSION_KEY, []);

        if ($quantity <= 0) {
            unset($items[$variantId]);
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

        return $this->getSnapshot();
    }

    public function setGiftNote(?string $note): void
    {
        Session::put(self::NOTE_KEY, mb_substr(trim((string) $note), 0, 240));
    }

    public function clear(): void
    {
        Session::forget([self::SESSION_KEY, self::NOTE_KEY]);
    }

    public function getSnapshot(): array
    {
        $raw = Session::get(self::SESSION_KEY, []);
        if (empty($raw)) {
            return [
                'items' => [],
                'count' => 0,
                'subtotal' => 0,
                'gift_note' => (string) Session::get(self::NOTE_KEY, ''),
                'free_shipping_threshold' => (int) SettingService::get('free_shipping_threshold_pkr', 6000),
            ];
        }

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', array_keys($raw))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $items = [];
        $count = 0;
        $subtotal = 0;
        $cleaned = [];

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

            $items[] = [
                'variant_id' => $variant->id,
                'product_id' => $variant->product_id,
                'slug' => $variant->product->slug,
                'sku' => $variant->sku,
                'name' => $variant->product->name,
                'weight' => $variant->weight_label,
                'origin' => $variant->product->origin,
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

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'gift_note' => (string) Session::get(self::NOTE_KEY, ''),
            'free_shipping_threshold' => (int) SettingService::get('free_shipping_threshold_pkr', 6000),
        ];
    }
}
