<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'driver_id')) {
                $table->unsignedBigInteger('driver_id')->nullable()->index()->after('driver_name');
            }

            if (! Schema::hasColumn('orders', 'delivery_run_id')) {
                $table->char('delivery_run_id', 36)->nullable()->index()->after('driver_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $drops = [];
            if (Schema::hasColumn('orders', 'delivery_run_id')) {
                $drops[] = 'delivery_run_id';
            }
            if (Schema::hasColumn('orders', 'driver_id')) {
                $drops[] = 'driver_id';
            }
            if (! empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
