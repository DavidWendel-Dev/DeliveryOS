<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'fiscal_class')) {
                $table->string('fiscal_class', 60)->nullable()->after('fiscal_icms_cst');
            }

            if (! Schema::hasColumn('products', 'fiscal_confidence')) {
                $table->decimal('fiscal_confidence', 5, 2)->nullable()->after('fiscal_class');
            }

            if (! Schema::hasColumn('products', 'fiscal_source')) {
                $table->string('fiscal_source', 80)->nullable()->after('fiscal_confidence');
            }

            if (! Schema::hasColumn('products', 'fiscal_keywords')) {
                $table->json('fiscal_keywords')->nullable()->after('fiscal_source');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $drops = [];

            foreach (['fiscal_class', 'fiscal_confidence', 'fiscal_source', 'fiscal_keywords'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $drops[] = $column;
                }
            }

            if (! empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
