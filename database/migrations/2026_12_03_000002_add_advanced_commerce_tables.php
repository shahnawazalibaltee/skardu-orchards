<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description', 180)->nullable();
            $table->string('type', 24)->default('percentage'); // percentage | fixed_pkr | free_shipping
            $table->unsignedInteger('value')->default(0);
            $table->unsignedInteger('min_order_pkr')->default(0);
            $table->unsignedInteger('max_discount_pkr')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('coupon_code', 40)->nullable()->after('gift_note');
            $table->unsignedInteger('discount_pkr')->default(0)->after('subtotal_pkr');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->text('custom_details')->nullable()->after('origin_snapshot');
        });

        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reviewer_name', 120);
            $table->string('reviewer_city', 100)->nullable();
            $table->string('reviewer_email', 160);
            $table->unsignedTinyInteger('rating');
            $table->string('title', 160)->nullable();
            $table->text('body');
            $table->boolean('is_verified_purchase')->default(false);
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            $table->index(['product_id', 'is_approved']);
        });

        Schema::create('journal_posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 180)->unique();
            $table->string('title', 200);
            $table->string('subtitle', 260)->nullable();
            $table->string('category', 80)->default('Harvest Notes');
            $table->text('excerpt');
            $table->longText('body');
            $table->string('cover_image', 255)->default('assets/images/origin-skardu-valley.jpg');
            $table->string('cover_alt', 255)->nullable();
            $table->string('author_name', 120)->default('Skardu Editorial Desk');
            $table->unsignedTinyInteger('read_time_minutes')->default(4);
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 260)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->string('email', 160);
            $table->string('phone', 32)->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['product_variant_id', 'notified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
        Schema::dropIfExists('journal_posts');
        Schema::dropIfExists('product_reviews');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('custom_details');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['coupon_code', 'discount_pkr']);
        });

        Schema::dropIfExists('coupons');
    }
};
