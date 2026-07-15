<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adiciona as chaves de credenciais OAuth Marketplace do Mercado Pago
 * em platform_settings, para que o super admin possa configurar
 * o Client ID / Client Secret pela interface (em vez do .env)
 * e possa conectar a própria conta MP via botão OAuth.
 */
return new class extends Migration {
    public function up(): void
    {
        $now = now();

        $defaults = [
            // Credenciais da aplicação em developers.mercadopago.com
            ['key' => 'mp_client_id',      'value' => null, 'is_encrypted' => 0],
            ['key' => 'mp_client_secret',  'value' => null, 'is_encrypted' => 1],

            // Dados da conta MP conectada via OAuth pelo dono do SaaS
            ['key' => 'mp_refresh_token',  'value' => null, 'is_encrypted' => 1],
            ['key' => 'mp_user_id',        'value' => null, 'is_encrypted' => 0],
            ['key' => 'mp_user_email',     'value' => null, 'is_encrypted' => 0],
            ['key' => 'mp_token_expires_at', 'value' => null, 'is_encrypted' => 0],
            ['key' => 'mp_live_mode',      'value' => null, 'is_encrypted' => 0],
            ['key' => 'mp_connected_at',   'value' => null, 'is_encrypted' => 0],
        ];

        foreach ($defaults as $s) {
            $exists = DB::table('platform_settings')->where('key', $s['key'])->exists();
            if (! $exists) {
                DB::table('platform_settings')->insert([
                    'key' => $s['key'],
                    'value' => $s['value'],
                    'is_encrypted' => $s['is_encrypted'],
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('platform_settings')->whereIn('key', [
            'mp_client_id',
            'mp_client_secret',
            'mp_refresh_token',
            'mp_user_id',
            'mp_user_email',
            'mp_token_expires_at',
            'mp_live_mode',
            'mp_connected_at',
        ])->delete();
    }
};
