<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_runs')) {
            Schema::create('delivery_runs', function (Blueprint $table): void {
                $table->char('id', 36)->primary();
                $table->string('restaurant_slug')->index();
                $table->char('order_id', 36)->unique();
                $table->unsignedBigInteger('order_number')->nullable()->index();
                $table->unsignedBigInteger('driver_id')->nullable()->index();
                $table->string('status', 30)->default('offered')->index();
                $table->text('customer_address')->nullable();
                $table->decimal('customer_latitude', 10, 7)->nullable();
                $table->decimal('customer_longitude', 10, 7)->nullable();
                $table->string('tracking_token', 80)->unique();
                $table->timestamp('tracking_expires_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('last_location_at')->nullable();
                $table->timestamps();

                $table->index(['restaurant_slug', 'status'], 'delivery_runs_restaurant_status_idx');
            });
        }

        if (! Schema::hasTable('driver_sessions')) {
            Schema::create('driver_sessions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('driver_id')->index();
                $table->string('restaurant_slug')->index();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamp('expires_at')->index();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->index(['driver_id', 'expires_at'], 'driver_sessions_driver_exp_idx');
            });
        }

        if (! Schema::hasTable('driver_location_points')) {
            Schema::create('driver_location_points', function (Blueprint $table): void {
                $table->id();
                $table->char('delivery_run_id', 36)->index();
                $table->unsignedBigInteger('driver_id')->index();
                $table->string('restaurant_slug')->index();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->decimal('speed_kmh', 8, 2)->nullable();
                $table->unsignedSmallInteger('heading')->nullable();
                $table->decimal('accuracy_m', 8, 2)->nullable();
                $table->timestamp('recorded_at')->index();
                $table->timestamps();

                $table->index(['delivery_run_id', 'recorded_at'], 'driver_location_run_recorded_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_location_points');
        Schema::dropIfExists('driver_sessions');
        Schema::dropIfExists('delivery_runs');
    }
};
