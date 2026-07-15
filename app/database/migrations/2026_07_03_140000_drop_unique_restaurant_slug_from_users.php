<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove o índice UNIQUE de users.restaurant_slug.
 *
 * Motivo: originalmente restaurant_slug era único porque só donos de restaurante
 * (role='owner') estavam na tabela users. Agora clientes finais das lojas também
 * são gravados em users com role='customer', o que torna a unicidade global
 * incorreta — várias pessoas podem ser clientes da mesma loja.
 *
 * A unicidade lógica passa a ser garantida no controller (StorefrontController::registerCustomer
 * já valida "este WhatsApp já está cadastrado nesta loja" antes do INSERT).
 * Adicionamos também um índice não-único para manter performance nas consultas.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Descobre o nome real do índice (pode ser users_restaurant_slug_unique
        // ou outro conforme convenção do MySQL). Se não existir, apenas segue.
        $indexes = collect(DB::select("SHOW INDEXES FROM users WHERE Column_name = 'restaurant_slug'"));
        foreach ($indexes as $idx) {
            if ((int) $idx->Non_unique === 0) {
                try {
                    DB::statement('ALTER TABLE `users` DROP INDEX `' . $idx->Key_name . '`');
                } catch (\Throwable $e) {
                    // ignora se já foi removido
                }
            }
        }

        // Recria índice não-único para manter performance (idempotente).
        $hasIndex = collect(DB::select("SHOW INDEXES FROM users WHERE Column_name = 'restaurant_slug' AND Non_unique = 1"))->isNotEmpty();
        if (! $hasIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('restaurant_slug', 'users_restaurant_slug_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            try { $table->dropIndex('users_restaurant_slug_index'); } catch (\Throwable $e) {}
            try { $table->unique('restaurant_slug'); } catch (\Throwable $e) {}
        });
    }
};
