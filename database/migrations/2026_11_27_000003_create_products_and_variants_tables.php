<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('local_name')->nullable();
            $table->string('origin');
            $table->string('harvest_season')->nullable();
            $table->string('tasting_notes');
            $table->string('badge')->nullable();
            $table->json('attributes')->nullable();
            $table->text('short_description');
            $table->text('full_description');
            $table->text('ingredients')->nullable();
            $table->text('storage_instructions')->nullable();
            $table->text('pairing_notes')->nullable();
            $table->string('primary_image');
            $table->json('gallery_images')->nullable();
            $table->string('image_alt')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->unique();
            $table->string('weight_label', 64);
            $table->unsignedInteger('weight_grams')->default(250);
            $table->unsignedInteger('price_pkr');
            $table->unsignedInteger('compare_at_price_pkr')->nullable();
            $table->unsignedInteger('stock_quantity')->default(50);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};
