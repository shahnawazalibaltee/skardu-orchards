<?php

namespace App\Models;

use App\Mail\BackInStockMail;
use App\Services\CatalogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'weight_label',
        'weight_grams',
        'price_pkr',
        'compare_at_price_pkr',
        'stock_quantity',
        'low_stock_threshold',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight_grams' => 'integer',
            'price_pkr' => 'integer',
            'compare_at_price_pkr' => 'integer',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (ProductVariant $variant) {
            CatalogService::flushCache();

            // Automatically notify back-in-stock subscribers when an out-of-stock variant is restocked
            if (
                $variant->is_active
                && $variant->stock_quantity > 0
                && $variant->wasChanged('stock_quantity')
                && ((int) $variant->getOriginal('stock_quantity')) <= 0
                && Schema::hasTable('stock_alerts')
            ) {
                $variant->notifyWaitingSubscribers();
            }
        });
        static::deleted(fn () => CatalogService::flushCache());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function notifyWaitingSubscribers(): int
    {
        $waiting = $this->stockAlerts()->whereNull('notified_at')->get();
        if ($waiting->isEmpty()) {
            return 0;
        }

        $this->loadMissing('product');
        $sent = 0;

        foreach ($waiting as $alert) {
            try {
                Mail::to($alert->email)->send(new BackInStockMail($this));
                $alert->update(['notified_at' => now()]);
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Back-in-stock email failed for {$alert->email}: {$e->getMessage()}");
            }
        }

        return $sent;
    }

    public function isInStock(): bool
    {
        return $this->is_active && $this->stock_quantity > 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity > 0 && $this->stock_quantity <= $this->low_stock_threshold;
    }
}
