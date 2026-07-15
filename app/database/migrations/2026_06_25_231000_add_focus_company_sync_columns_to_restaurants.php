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
            if (! Schema::hasColumn('restaurants', 'nome_fantasia')) {
                $table->string('nome_fantasia')->nullable()->after('razao_social');
            }

            if (! Schema::hasColumn('restaurants', 'inscricao_estadual')) {
                $table->string('inscricao_estadual', 32)->nullable()->after('email');
            }

            if (! Schema::hasColumn('restaurants', 'inscricao_municipal')) {
                $table->string('inscricao_municipal', 32)->nullable()->after('inscricao_estadual');
            }

            if (! Schema::hasColumn('restaurants', 'regime_tributario')) {
                $table->unsignedTinyInteger('regime_tributario')->nullable()->after('inscricao_municipal');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_logradouro')) {
                $table->string('fiscal_logradouro')->nullable()->after('address');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_numero')) {
                $table->string('fiscal_numero', 20)->nullable()->after('fiscal_logradouro');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_complemento')) {
                $table->string('fiscal_complemento')->nullable()->after('fiscal_numero');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_bairro')) {
                $table->string('fiscal_bairro', 120)->nullable()->after('fiscal_complemento');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_municipio')) {
                $table->string('fiscal_municipio', 120)->nullable()->after('fiscal_bairro');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_uf')) {
                $table->string('fiscal_uf', 2)->nullable()->after('fiscal_municipio');
            }

            if (! Schema::hasColumn('restaurants', 'fiscal_cep')) {
                $table->string('fiscal_cep', 8)->nullable()->after('fiscal_uf');
            }

            if (! Schema::hasColumn('restaurants', 'csc_id_homologacao')) {
                $table->string('csc_id_homologacao', 10)->nullable()->after('csc');
            }

            if (! Schema::hasColumn('restaurants', 'focus_empresa_id')) {
                $table->unsignedBigInteger('focus_empresa_id')->nullable()->after('focus_token_producao');
            }

            if (! Schema::hasColumn('restaurants', 'focus_client_app_id')) {
                $table->unsignedBigInteger('focus_client_app_id')->nullable()->after('focus_empresa_id');
            }

            if (! Schema::hasColumn('restaurants', 'focus_sync_status')) {
                $table->string('focus_sync_status', 32)->default('nao_sincronizado')->after('focus_client_app_id');
            }

            if (! Schema::hasColumn('restaurants', 'focus_sync_message')) {
                $table->text('focus_sync_message')->nullable()->after('focus_sync_status');
            }

            if (! Schema::hasColumn('restaurants', 'focus_last_synced_at')) {
                $table->timestamp('focus_last_synced_at')->nullable()->after('focus_sync_message');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('restaurants')) {
            return;
        }

        Schema::table('restaurants', function (Blueprint $table): void {
            $drops = [];

            foreach ([
                'nome_fantasia',
                'inscricao_estadual',
                'inscricao_municipal',
                'regime_tributario',
                'fiscal_logradouro',
                'fiscal_numero',
                'fiscal_complemento',
                'fiscal_bairro',
                'fiscal_municipio',
                'fiscal_uf',
                'fiscal_cep',
                'csc_id_homologacao',
                'focus_empresa_id',
                'focus_client_app_id',
                'focus_sync_status',
                'focus_sync_message',
                'focus_last_synced_at',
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
};
