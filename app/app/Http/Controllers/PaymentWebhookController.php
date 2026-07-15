<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Recebe notificações dos gateways de pagamento e atualiza payment_intents + orders.
 *
 * Enquanto o cliente não configurou os tokens reais, o webhook simplesmente aceita
 * a chamada, registra em log e responde 200 — sem quebrar nada.
 */
class PaymentWebhookController extends Controller
{
    public function mercadopago(Request $request): JsonResponse
    {
        $payload = $request->all();
        Log::info('MercadoPago webhook received.', ['payload' => $payload]);

        // O webhook do MP v2 envia apenas o ID do recurso — precisamos consultar a API
        // para saber o status real e o external_reference (que salvamos como order.id).
        $paymentId = (string) ($payload['data']['id'] ?? $payload['resource'] ?? '');
        $topic = (string) ($payload['type'] ?? $payload['topic'] ?? '');

        if ($paymentId === '' || $topic === '' || $topic === 'test') {
            return response()->json(['ok' => true]);
        }

        // Só nos interessam eventos de payment (para PIX + cartão).
        if (! str_contains($topic, 'payment')) {
            return response()->json(['ok' => true]);
        }

        try {
            [$status, $externalReference] = $this->fetchMercadoPagoPaymentStatus($paymentId);
        } catch (\Throwable $e) {
            Log::warning('MercadoPago: falha ao consultar payment.', ['id' => $paymentId, 'error' => $e->getMessage()]);
            return response()->json(['ok' => true]);
        }

        if ($status === null) {
            return response()->json(['ok' => true]);
        }

        // Tenta achar o intent pelo external_id (payment id direto),
        // e se não achar (caso do checkout de cartão que salvou preference_id),
        // tenta pelo external_reference (order.id).
        $intent = DB::table('payment_intents')
            ->where('provider', 'mercadopago')
            ->where('external_id', $paymentId)
            ->first();

        if (! $intent && $externalReference !== '') {
            $intent = DB::table('payment_intents')
                ->where('provider', 'mercadopago')
                ->where('order_id', $externalReference)
                ->first();
        }

        if ($intent) {
            $this->applyIntentStatus($intent, $status, $paymentId);
        }

        return response()->json(['ok' => true]);
    }

    public function stripe(Request $request): JsonResponse
    {
        $payload = $request->all();
        Log::info('Stripe webhook received.', ['type' => $payload['type'] ?? null]);

        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];
        $externalId = (string) ($object['id'] ?? '');
        $clientRef = (string) ($object['client_reference_id'] ?? '');

        $status = match (true) {
            $type === 'checkout.session.completed' => 'paid',
            $type === 'checkout.session.expired' => 'expired',
            $type === 'checkout.session.async_payment_failed' => 'failed',
            $type === 'payment_intent.succeeded' => 'paid',
            $type === 'payment_intent.payment_failed' => 'failed',
            $type === 'payment_intent.canceled' => 'cancelled',
            default => null,
        };

        if ($status === null || $externalId === '') {
            return response()->json(['ok' => true]);
        }

        $intent = DB::table('payment_intents')
            ->where('provider', 'stripe')
            ->where('external_id', $externalId)
            ->first();

        if (! $intent && $clientRef !== '') {
            // client_reference_id = order.id
            $intent = DB::table('payment_intents')
                ->where('provider', 'stripe')
                ->where('order_id', $clientRef)
                ->first();
        }

        if ($intent) {
            $this->applyIntentStatus($intent, $status, $externalId);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Consulta a API do Mercado Pago para pegar status + external_reference de um payment.
     * Precisa usar o access_token do restaurante — descobrimos pelo external_reference (order_id).
     *
     * @return array{0: string|null, 1: string} [status normalizado, external_reference]
     */
    private function fetchMercadoPagoPaymentStatus(string $paymentId): array
    {
        // Como não temos slug ainda, vamos tentar todos os tokens ativos.
        $accounts = DB::table('restaurant_payment_accounts')
            ->where('provider', 'mercadopago')
            ->where('status', 'connected')
            ->whereNotNull('access_token')
            ->get(['access_token']);

        foreach ($accounts as $acc) {
            $token = $this->decryptToken((string) $acc->access_token);
            if ($token === '') {
                continue;
            }

            $response = \Illuminate\Support\Facades\Http::withToken($token)
                ->timeout((int) config('deliveryos.payments.timeout', 20))
                ->acceptJson()
                ->get('https://api.mercadopago.com/v1/payments/'.$paymentId);

            if (! $response->successful()) {
                continue;
            }

            $data = $response->json();
            $rawStatus = (string) ($data['status'] ?? '');
            $externalRef = (string) ($data['external_reference'] ?? '');

            $status = match ($rawStatus) {
                'approved' => 'paid',
                'rejected' => 'failed',
                'cancelled' => 'cancelled',
                'expired' => 'expired',
                'pending', 'in_process', 'authorized' => 'pending',
                default => null,
            };

            return [$status, $externalRef];
        }

        return [null, ''];
    }

    private function applyIntentStatus(object $intent, string $status, string $externalIdFromWebhook): void
    {
        $updates = [
            'status' => $status,
            'updated_at' => now(),
        ];
        if ($status === 'paid') {
            $updates['paid_at'] = now();
        }
        // Se o intent estava com preference_id e o webhook trouxe payment_id, atualiza para o payment_id.
        if ((string) $intent->external_id !== $externalIdFromWebhook && $externalIdFromWebhook !== '' && $status === 'paid') {
            $updates['external_id'] = $externalIdFromWebhook;
        }
        DB::table('payment_intents')->where('id', $intent->id)->update($updates);

        if ($status === 'paid') {
            $order = DB::table('orders')->where('id', $intent->order_id)->first(['id', 'status', 'restaurant_slug', 'order_number', 'customer_name', 'customer_phone', 'order_type']);
            if ($order) {
                $updates = [
                    'payment_status' => 'paid',
                    'updated_at' => now(),
                ];
                // Se estava aguardando pagamento, promove para "novo" (aparece no kanban).
                if ((string) $order->status === 'aguardando_pagamento') {
                    $updates['status'] = 'novo';
                }
                DB::table('orders')->where('id', $order->id)->update($updates);

                // Notifica o restaurante (activity feed) e o cliente (whatsapp) só quando destravou o pedido.
                if ((string) $order->status === 'aguardando_pagamento') {
                    try {
                        // Activity feed do painel do admin: "Novo pedido recebido"
                        DB::table('restaurant_activities')->insert([
                            'restaurant_slug' => $order->restaurant_slug,
                            'message' => "Novo pedido #{$order->order_number} recebido (pagamento confirmado)",
                            'color' => 'var(--green)',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } catch (\Throwable $e) {
                        Log::warning('Falha ao registrar activity feed do pagamento.', ['error' => $e->getMessage()]);
                    }
                }
            }
        } elseif (in_array($status, ['cancelled', 'expired', 'failed'], true)) {
            // Se o gateway avisou que o pagamento falhou e o pedido ainda está aguardando,
            // cancela automaticamente o pedido.
            $order = DB::table('orders')->where('id', $intent->order_id)->first(['id', 'status']);
            if ($order && (string) $order->status === 'aguardando_pagamento') {
                DB::table('orders')->where('id', $order->id)->update([
                    'status' => 'cancelado',
                    'payment_status' => $status === 'expired' ? 'expired' : 'failed',
                    'cancel_reason' => match ($status) {
                        'expired' => 'Pagamento expirado sem confirmação',
                        'cancelled' => 'Pagamento cancelado pelo cliente',
                        default => 'Falha no pagamento',
                    },
                    'cancelled_at' => now(),
                    'cancelled_by' => 'system',
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function decryptToken(string $encrypted): string
    {
        if ($encrypted === '') {
            return '';
        }
        try {
            return (string) Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return $encrypted;
        }
    }
}
