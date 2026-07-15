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
            $table->unsignedBigInteger('order_number')->nullable()->after('id');
            $table->string('order_type')->default('delivery')->after('status');
            $table->string('payment_method')->default('pix')->after('order_type');
            $table->string('table_label')->nullable()->after('payment_method');
            $table->text('notes')->nullable()->after('table_label');
            $table->string('driver_name')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'order_number',
                'order_type',
                'payment_method',
                'table_label',
                'notes',
                'driver_name',
            ]);
        });
    }
};
