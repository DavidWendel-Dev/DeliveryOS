<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mesas do restaurante para o sistema de pedido via QR Code (consumo local / dine-in).
 *
 * Cada mesa tem um token único (qr_token) que é embutido no QR impresso.
 * O cliente escaneia → cai em /loja/{slug}/mesa/{qr_token} → cardápio no modo dine-in.
 *
 * Sem FK explícita para restaurants (por slug, mesmo padrão do resto do projeto).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('label', 60);              // Ex: "Mesa 4", "Balcão 1"
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->uuid('qr_token')->unique();       // Token secreto do QR
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);  // Para ordenação
            $table->text('notes')->nullable();        // Observação interna (opcional)
            $table->timestamps();

            $table->unique(['restaurant_slug', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
