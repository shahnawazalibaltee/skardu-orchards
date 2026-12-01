<?php

namespace App\Models;

use App\Services\CatalogService;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'local_name',
        'harvest_window',
        'elevation',
        'tagline',
        'editorial_intro',
        'storage_note',
        'image_path',
        'image_alt',
        'sort_order',
        'is_active',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => CatalogService::flushCache());
        static::deleted(fn () => CatalogService::flushCache());
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->orderBy('sort_order');
    }

    public function getImageUrlAttribute(): string
    {
        return MediaService::url($this->image_path);
    }
}
