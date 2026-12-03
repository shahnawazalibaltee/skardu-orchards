<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name',
        'product_slug',
        'sku',
        'weight_label',
        'origin_snapshot',
        'custom_details',
        'image_snapshot',
        'unit_price_pkr',
        'quantity',
        'line_total_pkr',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_pkr' => 'integer',
            'quantity' => 'integer',
            'line_total_pkr' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
