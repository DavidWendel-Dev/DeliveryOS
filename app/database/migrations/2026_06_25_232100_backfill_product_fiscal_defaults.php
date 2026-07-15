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

        DB::table('products')->whereNull('fiscal_ncm')->update(['fiscal_ncm' => '21069090']);
        DB::table('products')->whereNull('fiscal_cfop')->update(['fiscal_cfop' => '5102']);
        DB::table('products')->whereNull('fiscal_unidade')->update(['fiscal_unidade' => 'UN']);
        DB::table('products')->whereNull('fiscal_icms_origem')->update(['fiscal_icms_origem' => '0']);
        DB::table('products')->whereNull('fiscal_icms_cst')->update(['fiscal_icms_cst' => '102']);
    }

    public function down(): void
    {
        // noop
    }
};
