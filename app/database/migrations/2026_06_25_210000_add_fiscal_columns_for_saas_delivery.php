<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurants')) {
            Schema::table('restaurants', function (Blueprint $table): void {
                if (! Schema::hasColumn('restaurants', 'razao_social')) {
                    $table->string('razao_social')->nullable()->after('name');
                }

                if (! Schema::hasColumn('restaurants', 'email')) {
                    $table->string('email')->nullable()->after('cnpj');
                }

                if (! Schema::hasColumn('restaurants', 'focus_token')) {
                    $table->text('focus_token')->nullable()->after('email');
                }

                if (! Schema::hasColumn('restaurants', 'focus_token_homologacao')) {
                    $table->text('focus_token_homologacao')->nullable()->after('focus_token');
                }

                if (! Schema::hasColumn('restaurants', 'focus_token_producao')) {
                    $table->text('focus_token_producao')->nullable()->after('focus_token_homologacao');
                }

                if (! Schema::hasColumn('restaurants', 'csc')) {
                    $table->string('csc')->nullable()->after('focus_token_producao');
                }

                if (! Schema::hasColumn('restaurants', 'certificado_a1_path')) {
                    $table->string('certificado_a1_path')->nullable()->after('csc');
                }

                if (! Schema::hasColumn('restaurants', 'status')) {
                    $table->string('status')->default('ativo')->after('certificado_a1_path');
                }
            });
        }

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table): void {
                if (! Schema::hasColumn('customers', 'cpf')) {
                    $table->string('cpf', 14)->nullable()->after('name');
                }

                if (! Schema::hasColumn('customers', 'telefone')) {
                    $table->string('telefone', 25)->nullable()->after('cpf');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('orders', 'restaurante_id')) {
                    $table->unsignedBigInteger('restaurante_id')->nullable()->index()->after('restaurant_slug');
                }

                if (! Schema::hasColumn('orders', 'cliente_id')) {
                    $table->unsignedBigInteger('cliente_id')->nullable()->index()->after('restaurante_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                $drops = [];

                if (Schema::hasColumn('orders', 'cliente_id')) {
                    $drops[] = 'cliente_id';
                }

                if (Schema::hasColumn('orders', 'restaurante_id')) {
                    $drops[] = 'restaurante_id';
                }

                if (! empty($drops)) {
                    $table->dropColumn($drops);
                }
            });
        }

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table): void {
                $drops = [];

                if (Schema::hasColumn('customers', 'telefone')) {
                    $drops[] = 'telefone';
                }

                if (Schema::hasColumn('customers', 'cpf')) {
                    $drops[] = 'cpf';
                }

                if (! empty($drops)) {
                    $table->dropColumn($drops);
                }
            });
        }

        if (Schema::hasTable('restaurants')) {
            Schema::table('restaurants', function (Blueprint $table): void {
                $drops = [];

                foreach ([
                    'razao_social',
                    'email',
                    'focus_token',
                    'focus_token_homologacao',
                    'focus_token_producao',
                    'csc',
                    'certificado_a1_path',
                    'status',
                ] as $column) {
                    if (Schema::hasColumn('restaurants', $column)) {
                        $drops[] = $column;
                    }
                }

                if (! empty($drops)) {
                    $table->dropColumn($drops);
                }
            });
        }
    }
};
