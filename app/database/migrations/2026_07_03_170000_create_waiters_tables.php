<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Garçons do restaurante. Cada garçom tem login próprio (telefone + senha)
 * e acessa apenas o PDV. Não vê configurações nem faturamento consolidado.
 * Padrão inspirado na tabela `drivers`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waiters', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->string('email', 190)->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['restaurant_slug', 'phone']);
        });

        Schema::create('waiter_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('waiter_id')->index();
            $table->string('restaurant_slug')->index();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waiter_sessions');
        Schema::dropIfExists('waiters');
    }
};
