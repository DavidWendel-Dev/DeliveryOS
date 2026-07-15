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
        Schema::create('order_whatsapp_review_flows', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->uuid('order_id')->index();
            $table->unsignedBigInteger('order_number')->nullable();
            $table->string('instance_name')->nullable();
            $table->string('phone', 25)->index();
            $table->string('customer_name')->nullable();
            $table->string('status', 40)->default('awaiting_rating')->index();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment')->nullable();
            $table->unsignedBigInteger('review_id')->nullable()->index();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('rated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['order_id', 'phone'], 'order_whatsapp_review_order_phone_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_whatsapp_review_flows');
    }
};
