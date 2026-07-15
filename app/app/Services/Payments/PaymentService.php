<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service unificado de pagamentos.
 *
 * Estrategia:
 *  - Cada restaurante pode ter uma conta OAuth (stripe/mercadopago) em restaurant_payment_accounts.
 *  - Se nao houver token valido, o service cai automaticamente no driver 'pix_manual'
 *    (gera intent no banco com a chave PIX cadastrada em restaurant_settings.fiscal.pix_key
 *    ou notes indicativos) para nao bloquear o fluxo.
 *  - Quando o cliente colocar os tokens em .env / OAuth, os drivers reais assumem sozinhos.
 *
 * Uso:
 *   $intent = app(PaymentService::class)->createIntent($order, $paymentMethod);
 */
class PaymentService
{
    public function __construct(
        private readonly PixManualDriver $pixManualDriver,
        private readonly MockDriver $mockDriver,
        private readonly MercadoPagoDriver $mercadoPagoDriver,
        private readonly StripeDriver $stripeDriver,
    ) {}

    /**
     * Cria uma intent de pagamento para o pedido informado.
     *
     * @param  object  $order  linha da tabela orders (com restaurant_slug, id, total)
     */
    public function createIntent(object $order, string $paymentMethod): PaymentIntentResult
    {
        $slug = (string) ($order->restaurant_slug ?? '');
        $amount = (float) ($order->total ?? 0);

        if ($amount <= 0) {
            return PaymentIntentResult::skipped('amount_zero');
        }

        // Pagamento na entrega/retirada nao gera intent online.
        $offlineMethods = ['dinheiro', 'cash', 'cartao_maquineta', 'card_terminal'];
        if (in_array(mb_strtolower($paymentMethod), $offlineMethods, true)) {
            return PaymentIntentResult::skipped('offline_method');
        }

        $driver = $this->resolveDriver($slug, $paymentMethod);

        try {
            $intentData = $driver->create($order, $paymentMethod);
        } catch (\Throwable $e) {
            Log::error('Falha ao criar payment intent.', [
                'slug' => $slug,
                'order_id' => (string) ($order->id ?? ''),
                'driver' => $driver::providerId(),
                'error' => $e->getMessage(),
            ]);

            return PaymentIntentResult::error($e->getMessage());
        }

        $id = (string) Str::uuid();
        DB::table('payment_intents')->insert([
            'id' => $id,
            'restaurant_slug' => $slug,
            'order_id' => (string) ($order->id ?? ''),
            'provider' => $driver::providerId(),
            'status' => $intentData['status'] ?? 'pending',
            'amount' => $amount,
            'currency' => 'BRL',
            'external_id' => $intentData['external_id'] ?? null,
            'qr_code' => $intentData['qr_code'] ?? null,
            'qr_code_image' => $intentData['qr_code_image'] ?? null,
            'checkout_url' => $intentData['checkout_url'] ?? null,
            'payload' => isset($intentData['brick'])
                ? json_encode(['brick' => $intentData['brick']], JSON_UNESCAPED_UNICODE)
                : (isset($intentData['payload']) ? json_encode($intentData['payload'], JSON_UNESCAPED_UNICODE) : null),
            'provider_response' => isset($intentData['raw']) ? json_encode($intentData['raw'], JSON_UNESCAPED_UNICODE) : null,
            'expires_at' => $intentData['expires_at'] ?? now()->addHours(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return PaymentIntentResult::ok(
            id: $id,
            provider: $driver::providerId(),
            status: (string) ($intentData['status'] ?? 'pending'),
            qrCode: $intentData['qr_code'] ?? null,
            qrCodeImage: $intentData['qr_code_image'] ?? null,
            checkoutUrl: $intentData['checkout_url'] ?? null,
            expiresAt: $intentData['expires_at'] ?? null,
            brick: $intentData['brick'] ?? null,
        );
    }

    private function resolveDriver(string $slug, string $method): PaymentDriverContract
    {
        $method = mb_strtolower($method);

        // Método explícito manda no driver.
        if (in_array($method, ['pix', 'pix_manual'], true)) {
            $mpAccount = $this->activeAccount($slug, 'mercadopago');
            if ($mpAccount) {
                return $this->mercadoPagoDriver;
            }

            return $this->pixManualDriver;
        }

        if (in_array($method, ['cartao', 'credit', 'credit_card', 'debit', 'debit_card', 'card'], true)) {
            // Preferimos MP (Card Brick embutido) sobre Stripe Checkout (redireciona).
            // Stripe só é usado se explicitamente ativado via config.
            $mpAccount = $this->activeAccount($slug, 'mercadopago');
            if ($mpAccount) {
                return $this->mercadoPagoDriver;
            }

            if ((bool) config('deliveryos.payments.allow_stripe_redirect', false)) {
                $stripeAccount = $this->activeAccount($slug, 'stripe');
                if ($stripeAccount) {
                    return $this->stripeDriver;
                }
            }
        }

        // Se estiver em modo dev/mock (config), retorna mock; senão, PIX manual.
        if ((bool) config('deliveryos.payments.allow_mock', true) && app()->environment('local', 'testing')) {
            return $this->mockDriver;
        }

        return $this->pixManualDriver;
    }

    /**
     * Retorna true se existe um gateway REAL conectado que vá processar o pagamento
     * (Stripe ou Mercado Pago). PIX manual e Mock não contam como gateway real.
     * Usado para decidir se o pedido deve começar como "aguardando_pagamento".
     */
    public function hasRealGatewayFor(string $slug, string $method): bool
    {
        $method = mb_strtolower($method);

        if (in_array($method, ['pix', 'pix_manual'], true)) {
            return $this->activeAccount($slug, 'mercadopago') !== null;
        }

        if (in_array($method, ['cartao', 'credit', 'credit_card', 'debit', 'debit_card', 'card'], true)) {
            return $this->activeAccount($slug, 'stripe') !== null
                || $this->activeAccount($slug, 'mercadopago') !== null;
        }

        return false;
    }

    /**
     * Verifica se existe conta OAuth ativa para o provider.
     */
    private function activeAccount(string $slug, string $provider): ?object
    {
        return DB::table('restaurant_payment_accounts')
            ->where('restaurant_slug', $slug)
            ->where('provider', $provider)
            ->where('status', 'connected')
            ->whereNotNull('access_token')
            ->first();
    }
}
