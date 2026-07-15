<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adiciona suporte a Pessoa Física (CPF) ou Pessoa Jurídica (CNPJ) para restaurantes.
 *
 * - person_type: 'cpf' | 'cnpj' (default 'cnpj' para retrocompatibilidade)
 * - cpf: 11 dígitos, nullable
 *
 * Observação fiscal: emissão de NFC-e/NFe pela Focus NFe exige CNPJ como emitente.
 * Restaurantes cadastrados como CPF terão a aba fiscal bloqueada até regularizarem MEI/CNPJ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            if (! Schema::hasColumn('restaurants', 'person_type')) {
                $table->string('person_type', 4)->default('cnpj')->after('cnpj');
            }
            if (! Schema::hasColumn('restaurants', 'cpf')) {
                $table->string('cpf', 14)->nullable()->after('person_type');
            }
        });

        // Marca restaurantes existentes com CNPJ preenchido como pessoa jurídica.
        DB::table('restaurants')
            ->whereNotNull('cnpj')
            ->where('cnpj', '!=', '')
            ->update(['person_type' => 'cnpj']);
    }

    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            if (Schema::hasColumn('restaurants', 'cpf')) {
                $table->dropColumn('cpf');
            }
            if (Schema::hasColumn('restaurants', 'person_type')) {
                $table->dropColumn('person_type');
            }
        });
    }
};
