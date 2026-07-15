<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Cancela pedidos que ficaram em "aguardando_pagamento" por mais de X minutos.
 * O timeout é configurável em config/deliveryos.php (pending_payment_timeout_minutes).
 */
Artisan::command('orders:expire-pending-payment', function () {
    $minutes = (int) config('deliveryos.orders.pending_payment_timeout_minutes', 15);
    $cutoff = now()->subMinutes($minutes);

    $expired = DB::table('orders')
        ->where('status', 'aguardando_pagamento')
        ->where('created_at', '<', $cutoff)
        ->get(['id', 'order_number', 'restaurant_slug']);

    if ($expired->isEmpty()) {
        $this->info("Nenhum pedido pendente para expirar (>{$minutes} min).");
        return;
    }

    foreach ($expired as $order) {
        DB::table('orders')->where('id', $order->id)->update([
            'status' => 'cancelado',
            'payment_status' => 'expired',
            'cancel_reason' => "Pagamento não confirmado em {$minutes} minutos",
            'cancelled_at' => now(),
            'cancelled_by' => 'system',
            'updated_at' => now(),
        ]);
        try {
            DB::table('payment_intents')
                ->where('order_id', $order->id)
                ->whereIn('status', ['pending', 'processing'])
                ->update(['status' => 'expired', 'updated_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('Falha ao expirar payment_intents.', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    $this->info("Expirados: {$expired->count()} pedido(s) que estavam aguardando pagamento >{$minutes} min.");
})->purpose('Cancela pedidos aguardando pagamento cujo tempo expirou');

// Roda a cada minuto para expirar pedidos pendentes em tempo próximo do configurado.
Schedule::command('orders:expire-pending-payment')->everyMinute()->withoutOverlapping();

// Verifica assinaturas da plataforma diariamente (trials, renovações, suspensões)
Schedule::command('subscription:check')->dailyAt('03:00')->withoutOverlapping();
