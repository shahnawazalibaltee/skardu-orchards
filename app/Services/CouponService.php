<?php

namespace App\Services;

use App\Models\Coupon;

class CouponService
{
    /**
     * Validate a promo code against subtotal and return calculated discount & free-shipping flag.
     *
     * @return array{valid: bool, message: string, coupon: ?Coupon, code: ?string, discount_pkr: int, free_shipping: bool}
     */
    public function evaluate(?string $rawCode, int $subtotalPkr): array
    {
        $code = strtoupper(trim((string) $rawCode));
        if ($code === '') {
            return [
                'valid' => false,
                'message' => 'Please enter a promo code.',
                'coupon' => null,
                'code' => null,
                'discount_pkr' => 0,
                'free_shipping' => false,
            ];
        }

        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon || !$coupon->is_active) {
            return $this->fail("Promo code \"{$code}\" is not valid or no longer active.");
        }

        $now = now();
        if ($coupon->starts_at && $now->lt($coupon->starts_at)) {
            return $this->fail("Promo code \"{$code}\" is not active yet.");
        }

        if ($coupon->expires_at && $now->gt($coupon->expires_at)) {
            return $this->fail("Promo code \"{$code}\" has expired.");
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return $this->fail("Promo code \"{$code}\" has reached its redemption limit.");
        }

        if ($subtotalPkr < $coupon->min_order_pkr) {
            return $this->fail(
                "Promo code \"{$code}\" requires a minimum order of PKR " . number_format($coupon->min_order_pkr) . '.'
            );
        }

        $discount = 0;
        $freeShipping = false;

        if ($coupon->type === Coupon::TYPE_PERCENTAGE) {
            $discount = (int) round($subtotalPkr * min(100, max(0, $coupon->value)) / 100);
            if ($coupon->max_discount_pkr !== null) {
                $discount = min($discount, $coupon->max_discount_pkr);
            }
        } elseif ($coupon->type === Coupon::TYPE_FIXED_PKR) {
            $discount = min($subtotalPkr, max(0, $coupon->value));
        } elseif ($coupon->type === Coupon::TYPE_FREE_SHIPPING) {
            $freeShipping = true;
        }

        $label = match ($coupon->type) {
            Coupon::TYPE_PERCENTAGE => "{$coupon->value}% off applied",
            Coupon::TYPE_FIXED_PKR => 'PKR ' . number_format($discount) . ' discount applied',
            Coupon::TYPE_FREE_SHIPPING => 'Complimentary Pakistan delivery unlocked',
            default => 'Promo code applied',
        };

        return [
            'valid' => true,
            'message' => "{$coupon->code}: {$label}.",
            'coupon' => $coupon,
            'code' => $coupon->code,
            'discount_pkr' => max(0, $discount),
            'free_shipping' => $freeShipping,
        ];
    }

    private function fail(string $message): array
    {
        return [
            'valid' => false,
            'message' => $message,
            'coupon' => null,
            'code' => null,
            'discount_pkr' => 0,
            'free_shipping' => false,
        ];
    }
}
