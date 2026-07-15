<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sistema de caixa do PDV.
 *
 * cash_sessions: cada abertura de caixa vira uma sessão. Dono/gerente informa
 *   o fundo de troco (initial_amount), o sistema calcula esperado vs recebido
 *   ao fechar.
 *
 * cash_movements: sangrias, reforços, vendas, cancelamentos — tudo que movimenta
 *   dinheiro dentro de uma sessão de caixa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug')->index();
            $table->unsignedBigInteger('opened_by_user_id')->nullable();       // dono/gerente que abriu
            $table->string('opened_by_name', 120);
            $table->decimal('initial_amount', 12, 2)->default(0);              // fundo de troco
            $table->decimal('expected_amount', 12, 2)->nullable();             // calculado ao fechar
            $table->decimal('received_amount', 12, 2)->nullable();             // informado ao fechar
            $table->decimal('difference_amount', 12, 2)->nullable();           // sobra/falta
            $table->decimal('total_sales', 12, 2)->default(0);                 // agregados por método
            $table->decimal('total_cash', 12, 2)->default(0);
            $table->decimal('total_card', 12, 2)->default(0);
            $table->decimal('total_pix', 12, 2)->default(0);
            $table->decimal('total_other', 12, 2)->default(0);
            $table->decimal('total_sangria', 12, 2)->default(0);
            $table->decimal('total_reforco', 12, 2)->default(0);
            $table->string('status', 20)->default('open')->index();            // open | closed
            $table->text('notes')->nullable();
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by_user_id')->nullable();
            $table->string('closed_by_name', 120)->nullable();
            $table->timestamps();

            $table->index(['restaurant_slug', 'status', 'opened_at']);
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cash_session_id')->index();
            $table->string('restaurant_slug')->index();
            $table->string('type', 20);   // sangria | reforco | venda | cancelamento
            $table->string('method', 30)->nullable(); // dinheiro | cartao_maquineta | pix | outro
            $table->decimal('amount', 12, 2);
            $table->char('order_id', 36)->nullable(); // FK opcional para orders
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('actor_name', 120);
            $table->string('actor_role', 30);   // owner | waiter
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_sessions');
    }
};
