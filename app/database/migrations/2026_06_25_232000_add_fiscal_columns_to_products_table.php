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
            if (! Schema::hasColumn('products', 'fiscal_ncm')) {
                $table->string('fiscal_ncm', 8)->nullable()->after('stock_qty');
            }

            if (! Schema::hasColumn('products', 'fiscal_cfop')) {
                $table->string('fiscal_cfop', 4)->nullable()->after('fiscal_ncm');
            }

            if (! Schema::hasColumn('products', 'fiscal_unidade')) {
                $table->string('fiscal_unidade', 6)->nullable()->after('fiscal_cfop');
            }

            if (! Schema::hasColumn('products', 'fiscal_icms_origem')) {
                $table->string('fiscal_icms_origem', 1)->nullable()->after('fiscal_unidade');
            }

            if (! Schema::hasColumn('products', 'fiscal_icms_cst')) {
                $table->string('fiscal_icms_cst', 3)->nullable()->after('fiscal_icms_origem');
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

            foreach (['fiscal_ncm', 'fiscal_cfop', 'fiscal_unidade', 'fiscal_icms_origem', 'fiscal_icms_cst'] as $column) {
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
