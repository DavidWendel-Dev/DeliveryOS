<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')->nullable()->index();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category')->default('Pizza');
            $table->text('description')->nullable();
            $table->string('cnpj')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('instagram')->nullable();
            $table->string('public_url')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('accepting_orders')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('category')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('emoji', 8)->nullable();
            $table->string('status')->default('active');
            $table->unsignedInteger('sold_count')->default(0);
            $table->decimal('revenue_total', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('code');
            $table->string('type_label')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('uses_count')->default(0);
            $table->decimal('revenue_generated', 12, 2)->default(0);
            $table->string('usage_limit')->nullable();
            $table->string('expires_text')->nullable();
            $table->string('color')->default('orange');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('name');
            $table->string('email')->nullable();
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('total_spent', 12, 2)->default(0);
            $table->unsignedInteger('points')->default(0);
            $table->string('segment')->default('novo');
            $table->timestamp('last_order_at')->nullable();
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('vehicle')->default('moto');
            $table->string('password');
            $table->boolean('is_online')->default(false);
            $table->boolean('is_busy')->default(false);
            $table->unsignedInteger('trips_today')->default(0);
            $table->decimal('rating', 3, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('customer_name');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->decimal('food_score', 3, 2)->default(0);
            $table->decimal('delivery_score', 3, 2)->default(0);
            $table->decimal('packaging_score', 3, 2)->default(0);
            $table->decimal('service_score', 3, 2)->default(0);
            $table->boolean('needs_attention')->default(false);
            $table->timestamps();
        });

        Schema::create('restaurant_activities', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('message');
            $table->string('color')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurant_activities');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('products');
        Schema::dropIfExists('restaurants');
    }
};
