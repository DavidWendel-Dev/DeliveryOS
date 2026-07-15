<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_whatsapp_notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('restaurant_slug', 120)->index();
            $table->string('order_id', 80)->index();
            $table->string('order_status', 20)->index();
            $table->string('phone', 30)->nullable();
            $table->string('provider', 40)->default('evolution');
            $table->boolean('sent')->default(false);
            $table->string('failure_reason', 120)->nullable();
            $table->longText('payload')->nullable();
            $table->longText('provider_response')->nullable();
            $table->timestamps();

            $table->unique(['restaurant_slug', 'order_id', 'order_status'], 'order_whatsapp_unique_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_whatsapp_notifications');
    }
};
