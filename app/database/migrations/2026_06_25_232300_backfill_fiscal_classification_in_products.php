<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        DB::table('products')
            ->whereNull('fiscal_class')
            ->update([
                'fiscal_class' => DB::raw("CASE WHEN LOWER(COALESCE(category,'')) LIKE '%pizza%' OR LOWER(COALESCE(name,'')) LIKE '%pizza%' THEN 'pizza' ELSE 'default_food' END"),
                'fiscal_confidence' => DB::raw("CASE WHEN LOWER(COALESCE(category,'')) LIKE '%pizza%' OR LOWER(COALESCE(name,'')) LIKE '%pizza%' THEN 0.70 ELSE 0.45 END"),
                'fiscal_source' => 'auto_backfill_v1',
                'fiscal_keywords' => DB::raw("CASE WHEN LOWER(COALESCE(category,'')) LIKE '%pizza%' OR LOWER(COALESCE(name,'')) LIKE '%pizza%' THEN JSON_ARRAY('pizza') ELSE JSON_ARRAY() END"),
            ]);
    }

    public function down(): void
    {
        // noop
    }
};
