<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Read-through Catalog & Shipping Service.
 * Uses Laravel Cache (Redis in production via CACHE_STORE=redis) with automatic
 * invalidation on Category, Product, ProductVariant, and ShippingZone writes.
 */
class CatalogService
{
    private const TTL_SECONDS = 3600;

    public static function flushCache(): void
    {
        Cache::forget('skardu.catalog.categories');
        Cache::forget('skardu.catalog.products');
        Cache::forget('skardu.catalog.shipping_zones');
    }

    public function getCategories(): array
    {
        return Cache::remember('skardu.catalog.categories', self::TTL_SECONDS, function () {
            return Category::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Category $c) => $this->serializeCategory($c))
                ->all();
        });
    }

    public function getProducts(): array
    {
        return Cache::remember('skardu.catalog.products', self::TTL_SECONDS, function () {
            $query = Product::query()
                ->where('is_active', true)
                ->with(['category', 'activeVariants'])
                ->orderBy('sort_order');

            if (\Illuminate\Support\Facades\Schema::hasTable('product_reviews')) {
                $query->with(['approvedReviews']);
            }

            return $query->get()
                ->map(fn (Product $p) => $this->serializeProduct($p))
                ->all();
        });
    }

    public function getFeaturedProducts(): array
    {
        return array_values(array_filter(
            $this->getProducts(),
            fn (array $p) => $p['is_featured'] === true
        ));
    }

    public function getProductsByCategory(string $slug): array
    {
        if ($slug === 'all' || $slug === '') {
            return $this->getProducts();
        }
        return array_values(array_filter(
            $this->getProducts(),
            fn (array $p) => $p['category_slug'] === $slug
        ));
    }

    public function findCategoryBySlug(string $slug): ?array
    {
        foreach ($this->getCategories() as $cat) {
            if ($cat['slug'] === $slug) {
                return $cat;
            }
        }
        return null;
    }

    public function findProductBySlug(string $slug): ?array
    {
        foreach ($this->getProducts() as $product) {
            if ($product['slug'] === $slug) {
                return $product;
            }
        }
        return null;
    }

    public function getRelatedProducts(array $product, int $limit = 4): array
    {
        $all = $this->getProducts();
        $same = array_filter($all, fn ($p) => $p['id'] !== $product['id'] && $p['category_slug'] === $product['category_slug']);
        $other = array_filter($all, fn ($p) => $p['id'] !== $product['id'] && $p['category_slug'] !== $product['category_slug']);
        return array_slice(array_values(array_merge($same, $other)), 0, $limit);
    }

    public function getShippingZones(): array
    {
        return Cache::remember('skardu.catalog.shipping_zones', self::TTL_SECONDS, function () {
            return ShippingZone::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (ShippingZone $z) => [
                    'id' => $z->id,
                    'code' => $z->code,
                    'name' => $z->name,
                    'estimated_days' => $z->estimated_days,
                    'rate_pkr' => $z->rate_pkr,
                    'free_shipping_threshold_pkr' => $z->free_shipping_threshold_pkr,
                ])
                ->all();
        });
    }

    public function serializeCategory(Category $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'local_name' => $c->local_name,
            'harvest_window' => $c->harvest_window,
            'elevation' => $c->elevation,
            'tagline' => $c->tagline,
            'editorial_intro' => $c->editorial_intro,
            'storage_note' => $c->storage_note,
            'image' => $c->image_url,
            'alt' => $c->image_alt ?: $c->name,
            'products_count' => $c->products_count ?? 0,
            'meta_title' => $c->meta_title,
            'meta_description' => $c->meta_description,
            'updated_at' => $c->updated_at?->toAtomString(),
        ];
    }

    public function serializeProduct(Product $p): array
    {
        $variants = $p->activeVariants->map(fn ($v) => [
            'id' => $v->id,
            'sku' => $v->sku,
            'weight' => $v->weight_label,
            'weight_grams' => $v->weight_grams,
            'price' => $v->price_pkr,
            'compare_at_price' => $v->compare_at_price_pkr,
            'stock' => $v->stock_quantity,
            'in_stock' => $v->isInStock(),
            'low_stock' => $v->isLowStock(),
        ])->values()->all();

        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'category_slug' => $p->category?->slug ?? 'dried-apricots',
            'category_name' => $p->category?->name ?? 'Harvest',
            'name' => $p->name,
            'local_name' => $p->local_name,
            'origin' => $p->origin,
            'harvest_season' => $p->harvest_season,
            'tasting_notes' => $p->tasting_notes,
            'badge' => $p->badge,
            'attributes' => $p->attributes ?? [],
            'short_description' => $p->short_description,
            'full_description' => $p->full_description,
            'ingredients' => $p->ingredients,
            'storage' => $p->storage_instructions,
            'pairing' => $p->pairing_notes,
            'image' => $p->primary_image_url,
            'gallery' => $p->gallery_urls,
            'alt' => $p->image_alt ?: $p->name,
            'is_featured' => (bool) $p->is_featured,
            'starting_price' => $variants[0]['price'] ?? 0,
            'meta_title' => $p->meta_title,
            'meta_description' => $p->meta_description,
            'updated_at' => $p->updated_at?->toAtomString(),
            'reviews_count' => $p->relationLoaded('approvedReviews') ? $p->approvedReviews->count() : 0,
            'rating_avg' => ($p->relationLoaded('approvedReviews') && $p->approvedReviews->count() > 0)
                ? round((float) $p->approvedReviews->avg('rating'), 1)
                : null,
            'reviews' => $p->relationLoaded('approvedReviews')
                ? $p->approvedReviews->take(20)->map(fn ($r) => [
                    'id' => $r->id,
                    'reviewer_name' => $r->reviewer_name,
                    'reviewer_city' => $r->reviewer_city,
                    'rating' => $r->rating,
                    'title' => $r->title,
                    'body' => $r->body,
                    'is_verified_purchase' => (bool) $r->is_verified_purchase,
                    'date' => $r->created_at?->format('j F Y'),
                    'iso_date' => $r->created_at?->toDateString(),
                ])->values()->all()
                : [],
            'variants' => $variants,
        ];
    }
}
