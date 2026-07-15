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
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal', 10, 2)->nullable()->after('total');
            $table->decimal('delivery_fee', 10, 2)->nullable()->after('subtotal');
            $table->decimal('coupon_discount', 10, 2)->nullable()->after('delivery_fee');
            $table->string('coupon_code', 40)->nullable()->after('coupon_discount');
            $table->string('customer_phone', 25)->nullable()->after('customer_name');
            $table->string('delivery_address')->nullable()->after('customer_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal',
                'delivery_fee',
                'coupon_discount',
                'coupon_code',
                'customer_phone',
                'delivery_address',
            ]);
        });
    }
};
