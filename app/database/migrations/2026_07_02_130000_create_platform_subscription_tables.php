<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Colunas de assinatura em restaurants
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('subscription_status', 20)->default('trial')->after('status'); // trial | active | past_due | suspended | canceled
            $table->string('subscription_method', 20)->nullable()->after('subscription_status'); // pix | credit_card
            $table->timestamp('trial_ends_at')->nullable()->after('subscription_method');
            $table->timestamp('current_period_ends_at')->nullable()->after('trial_ends_at');
            $table->timestamp('subscription_suspended_at')->nullable()->after('current_period_ends_at');

            // IDs Mercado Pago
            $table->string('mp_preapproval_id', 100)->nullable()->after('subscription_suspended_at');
            $table->string('mp_customer_id', 100)->nullable()->after('mp_preapproval_id');
            $table->string('mp_last_payment_id', 100)->nullable()->after('mp_customer_id');
        });

        // Tabela de faturas (invoices da plataforma — R$ 20/mês dos restaurantes)
        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_slug', 191);
            $table->decimal('amount', 8, 2);
            $table->string('status', 20)->default('pending'); // pending | paid | failed | canceled | refunded
            $table->string('method', 20)->default('pix');     // pix | credit_card
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Dados PIX
            $table->string('mp_payment_id', 100)->nullable();
            $table->text('pix_qr_code')->nullable();
            $table->text('pix_qr_code_base64')->nullable();
            $table->text('pix_ticket_url')->nullable();
            $table->timestamp('pix_expires_at')->nullable();

            $table->text('failure_reason')->nullable();
            $table->json('mp_payload')->nullable();
            $table->timestamps();

            $table->index(['restaurant_slug', 'status']);
            $table->index(['status', 'due_at']);
            $table->index('mp_payment_id');
        });

        // Configurações globais chave-valor (Mercado Pago, trial, pricing, feature flags)
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamp('updated_at')->nullable();
        });

        // Seeds iniciais
        $now = now();
        DB::table('platform_settings')->insert([
            ['key' => 'trial_days',              'value' => '7',     'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'subscription_price',      'value' => '20.00', 'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'grace_days_after_due',    'value' => '3',     'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'pay_pix_enabled',         'value' => '1',     'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'pay_credit_card_enabled', 'value' => '0',     'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'pay_boleto_enabled',      'value' => '0',     'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'mp_access_token',         'value' => null,    'is_encrypted' => true,  'updated_at' => $now],
            ['key' => 'mp_public_key',           'value' => null,    'is_encrypted' => false, 'updated_at' => $now],
            ['key' => 'mp_webhook_secret',       'value' => null,    'is_encrypted' => true,  'updated_at' => $now],
        ]);

        // Backfill: restaurantes existentes ficam ativos (assumindo que já pagam ou são grandfathered)
        DB::table('restaurants')->update([
            'subscription_status' => 'active',
            'current_period_ends_at' => now()->addYears(10), // sem expiração pra existentes
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('platform_invoices');
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn([
                'subscription_status',
                'subscription_method',
                'trial_ends_at',
                'current_period_ends_at',
                'subscription_suspended_at',
                'mp_preapproval_id',
                'mp_customer_id',
                'mp_last_payment_id',
            ]);
        });
    }
};
