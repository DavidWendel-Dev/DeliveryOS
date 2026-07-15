<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table): void {
            if (! Schema::hasColumn('coupons', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('expires_text');
            }

            if (! Schema::hasColumn('coupons', 'per_customer_limit')) {
                $table->boolean('per_customer_limit')->default(true)->after('expires_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('coupons')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table): void {
            $drops = [];
            if (Schema::hasColumn('coupons', 'per_customer_limit')) {
                $drops[] = 'per_customer_limit';
            }
            if (Schema::hasColumn('coupons', 'expires_at')) {
                $drops[] = 'expires_at';
            }
            if (! empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
