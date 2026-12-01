<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32)->index(); // contact | corporate_gift | wholesale
            $table->string('name');
            $table->string('organization')->nullable();
            $table->string('email');
            $table->string('phone', 32)->nullable();
            $table->string('location')->nullable();
            $table->string('topic')->nullable();
            $table->unsignedInteger('estimated_quantity')->nullable();
            $table->text('message');
            $table->string('status', 32)->default('new')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('subscribed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('inquiries');
    }
};
