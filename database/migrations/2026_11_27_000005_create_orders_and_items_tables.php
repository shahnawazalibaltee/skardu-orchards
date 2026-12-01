<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email')->index();
            $table->string('customer_phone', 32);
            $table->string('shipping_address');
            $table->string('shipping_city', 100);
            $table->string('shipping_province', 100);
            $table->string('shipping_postal_code', 24)->nullable();
            $table->string('shipping_zone_code', 32);
            $table->string('shipping_zone_label');
            $table->string('payment_method', 32)->default('cod');
            $table->string('payment_status', 32)->default('pending')->index();
            $table->string('payment_reference')->nullable();
            $table->string('order_status', 32)->default('pending')->index();
            $table->string('courier_name', 80)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->text('gift_note')->nullable();
            $table->string('currency_code', 8)->default('PKR');
            $table->unsignedInteger('subtotal_pkr');
            $table->unsignedInteger('shipping_pkr');
            $table->unsignedInteger('total_pkr');
            $table->text('admin_notes')->nullable();
            $table->timestamp('placed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('product_slug');
            $table->string('sku', 64);
            $table->string('weight_label', 64);
            $table->string('origin_snapshot')->nullable();
            $table->string('image_snapshot')->nullable();
            $table->unsignedInteger('unit_price_pkr');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('line_total_pkr');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
