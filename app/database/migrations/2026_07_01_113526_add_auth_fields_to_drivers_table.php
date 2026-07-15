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
        Schema::table('drivers', function (Blueprint $table) {
            if (! Schema::hasColumn('drivers', 'phone')) {
                $table->string('phone', 30)->nullable()->after('name');
            }

            if (! Schema::hasColumn('drivers', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }

            if (! Schema::hasColumn('drivers', 'password')) {
                $table->string('password')->nullable()->after('vehicle');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            if (Schema::hasColumn('drivers', 'password')) {
                $table->dropColumn('password');
            }

            if (Schema::hasColumn('drivers', 'email')) {
                $table->dropColumn('email');
            }

            if (Schema::hasColumn('drivers', 'phone')) {
                $table->dropColumn('phone');
            }
        });
    }
};
