<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chamados de garçom disparados pelo cliente na mesa.
 * Ao tocar "Chamar garçom", cria um registro pendente que aparece no painel admin
 * com alerta sonoro. O admin marca como atendido depois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_waiter_calls', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->unsignedBigInteger('table_id');
            $table->string('table_label', 60);
            $table->string('reason', 60)->default('generico'); // generico | pedido | conta | agua | ...
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('acknowledged_at')->nullable();

            $table->index(['restaurant_slug', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_waiter_calls');
    }
};
