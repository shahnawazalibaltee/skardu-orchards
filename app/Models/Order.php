<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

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
        'paid_at',
        'order_status',
        'courier_name',
        'tracking_number',
        'dispatched_at',
        'delivered_at',
        'cancelled_at',
        'cancellation_reason',
        'gift_note',
        'coupon_code',
        'currency_code',
        'subtotal_pkr',
        'discount_pkr',
        'shipping_pkr',
        'total_pkr',
        'admin_notes',
        'placed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_pkr' => 'integer',
            'discount_pkr' => 'integer',
            'shipping_pkr' => 'integer',
            'total_pkr' => 'integer',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

    public static function orderStatusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Pending Verification',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_PACKING => 'Hand-Graded & Packing',
            self::STATUS_DISPATCHED => 'Dispatched / In Transit',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public static function paymentStatusLabels(): array
    {
        return [
            self::PAYMENT_PENDING => 'Pending (COD)',
            self::PAYMENT_AWAITING_VERIFICATION => 'Awaiting Bank / IBFT Verification',
            self::PAYMENT_PAID => 'Paid / Received',
            self::PAYMENT_REFUNDED => 'Refunded',
        ];
    }

    public static function courierOptions(): array
    {
        return [
            'TCS' => 'TCS Express',
            'Leopards' => 'Leopards Courier',
            'PostEx' => 'PostEx',
            'M&P' => 'Muller & Phipps (M&P)',
            'Pakistan Post' => 'Pakistan Post (UMS)',
            'Skardu Local Dispatch' => 'Skardu Local Rider / Direct',
            'DHL International' => 'DHL International',
        ];
    }

    public function verificationUrl(): string
    {
        return URL::signedRoute('orders.verify.show', ['orderNumber' => $this->order_number]);
    }

    public function whatsappConfirmationUrl(): ?string
    {
        $this->loadMissing('items');

        $itemsSummary = $this->items
            ->map(fn ($i) => "• {$i->quantity}× {$i->product_name} ({$i->weight_label})")
            ->implode("\n");

        $method = $this->payment_method === 'bank_transfer' ? 'Bank Transfer / IBFT' : 'Cash on Delivery (COD)';
        $total = 'PKR ' . number_format((int) $this->total_pkr);

        $message = "Assalam-o-Alaikum {$this->customer_name},\n"
            . "Thank you for ordering from *SKARDU ORCHARDS*.\n\n"
            . "*Order #:* {$this->order_number}\n"
            . ($itemsSummary ? "*Items:*\n{$itemsSummary}\n" : '')
            . "*Delivery:* {$this->shipping_address}, {$this->shipping_city}\n"
            . "*Total:* {$total} ({$method})\n\n"
            . "Before we hand-grade and pack your harvest, please confirm your order with one tap:\n"
            . $this->verificationUrl() . "\n\n"
            . "Or simply reply *YES* to confirm.";

        return $this->whatsappUrl($message);
    }

    public function scopeForCustomer(Builder $query, ?int $userId = null, ?string $email = null, ?string $phone = null): Builder
    {
        $normalizedPhone = preg_replace('/\D+/', '', (string) $phone);
        $phoneTail = strlen($normalizedPhone) >= 10 ? substr($normalizedPhone, -10) : $normalizedPhone;

        return $query->where(function (Builder $q) use ($userId, $email, $phone, $phoneTail) {
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
            if (filled($email)) {
                $q->orWhere('customer_email', $email);
            }
            if (filled($phone)) {
                $q->orWhere('customer_phone', $phone);
                if (strlen($phoneTail) >= 9) {
                    $q->orWhere('customer_phone', 'like', '%' . $phoneTail);
                }
            }
        });
    }

    public function whatsappUrl(?string $customMessage = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->customer_phone);
        if (!$digits) {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '92' . substr($digits, 1);
        }

        $statusLabel = self::orderStatusLabels()[$this->order_status] ?? $this->order_status;
        $trackingLine = ($this->courier_name && $this->tracking_number)
            ? " Courier: {$this->courier_name} (Tracking #: {$this->tracking_number})."
            : '';

        $message = $customMessage ?? "Assalam-o-Alaikum {$this->customer_name}, greetings from SKARDU ORCHARDS. Update on your harvest order {$this->order_number} (PKR " . number_format($this->total_pkr) . ") — status: {$statusLabel}.{$trackingLine}";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}
