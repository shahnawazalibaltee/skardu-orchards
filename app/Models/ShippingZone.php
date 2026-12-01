<?php

namespace App\Models;

use App\Services\CatalogService;
use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $fillable = [
        'code',
        'name',
        'estimated_days',
        'rate_pkr',
        'free_shipping_threshold_pkr',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rate_pkr' => 'integer',
            'free_shipping_threshold_pkr' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => CatalogService::flushCache());
        static::deleted(fn () => CatalogService::flushCache());
    }

    public function calculateRate(int $subtotalPkr): int
    {
        if ($subtotalPkr <= 0 || $subtotalPkr >= $this->free_shipping_threshold_pkr) {
            return 0;
        }
        return $this->rate_pkr;
    }
}
