<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('restaurants')) {
            return;
        }

        Schema::table('restaurants', function (Blueprint $table): void {
            if (! Schema::hasColumn('restaurants', 'certificado_a1_password')) {
                $table->text('certificado_a1_password')->nullable()->after('certificado_a1_path');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('restaurants') || ! Schema::hasColumn('restaurants', 'certificado_a1_password')) {
            return;
        }

        Schema::table('restaurants', function (Blueprint $table): void {
            $table->dropColumn('certificado_a1_password');
        });
    }
};
