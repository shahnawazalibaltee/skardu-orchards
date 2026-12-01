<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PACKING = 'packing';
    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_AWAITING_VERIFICATION = 'awaiting_verification';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'shipping_city',
        'shipping_province',
        'shipping_postal_code',
        'shipping_zone_code',
        'shipping_zone_label',
        'payment_method',
        'payment_status',
        'payment_reference',
        'order_status',
        'courier_name',
        'tracking_number',
        'gift_note',
        'currency_code',
        'subtotal_pkr',
        'shipping_pkr',
        'total_pkr',
        'admin_notes',
        'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_pkr' => 'integer',
            'shipping_pkr' => 'integer',
            'total_pkr' => 'integer',
            'placed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function orderStatusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Pending Verification',
            self::STATUS_CONFIRMED => 'Confirmed — Preparing Dispatch',
            self::STATUS_PACKING => 'Hand-Graded & Packing',
            self::STATUS_DISPATCHED => 'Dispatched via Courier',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public static function paymentStatusLabels(): array
    {
        return [
            self::PAYMENT_PENDING => 'Pending (COD)',
            self::PAYMENT_AWAITING_VERIFICATION => 'Awaiting Bank / IBFT Verification',
            self::PAYMENT_PAID => 'Paid',
            self::PAYMENT_REFUNDED => 'Refunded',
        ];
    }
}
