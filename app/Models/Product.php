<?php

namespace App\Models;

use App\Services\CatalogService;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'local_name',
        'origin',
        'harvest_season',
        'tasting_notes',
        'badge',
        'attributes',
        'short_description',
        'full_description',
        'ingredients',
        'storage_instructions',
        'pairing_notes',
        'primary_image',
        'gallery_images',
        'image_alt',
        'is_featured',
        'is_active',
        'sort_order',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'gallery_images' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => CatalogService::flushCache());
        static::deleted(fn () => CatalogService::flushCache());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function activeVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest();
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)
            ->where('is_approved', true)
            ->latest();
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        return MediaService::url($this->primary_image);
    }

    public function getGalleryUrlsAttribute(): array
    {
        $list = $this->gallery_images ?: [$this->primary_image];
        return array_values(array_map(fn ($img) => MediaService::url($img), $list));
    }
}
