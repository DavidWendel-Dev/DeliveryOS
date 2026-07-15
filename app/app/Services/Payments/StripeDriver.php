<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Driver Stripe (Payment Intents + Checkout Sessions).
 * Ativado somente quando existe token OAuth ativo em restaurant_payment_accounts.
 */
class StripeDriver implements PaymentDriverContract
{
    private const BASE_URL = 'https://api.stripe.com';

    public static function providerId(): string
    {
        return 'stripe';
    }

    public function create(object $order, string $paymentMethod): array
    {
        $account = $this->account((string) ($order->restaurant_slug ?? ''));
        if (! $account) {
            throw new \RuntimeException('Conta Stripe nao encontrada para o restaurante.');
        }

        $connectedAccountId = (string) ($account->external_account_id ?? '');
        if ($connectedAccountId === '') {
            throw new \RuntimeException('Stripe Connect account id ausente.');
        }

        $platformSecret = (string) config('services.stripe_connect.secret_key', '');
        if ($platformSecret === '') {
            throw new \RuntimeException('STRIPE_SECRET nao configurado na plataforma.');
        }

        $amountCents = (int) round(((float) ($order->total ?? 0)) * 100);
        $successUrl = rtrim(config('app.url'), '/').'/loja/'.$order->restaurant_slug.'/pedidos';
        $cancelUrl = rtrim(config('app.url'), '/').'/loja/'.$order->restaurant_slug;

        $response = Http::asForm()
            ->timeout((int) config('deliveryos.payments.timeout', 20))
            ->withHeaders(['Stripe-Account' => $connectedAccountId])
            ->withToken($platformSecret)
            ->post(self::BASE_URL.'/v1/checkout/sessions', [
                'mode' => 'payment',
                'client_reference_id' => (string) ($order->id ?? ''),
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'line_items[0][price_data][currency]' => 'brl',
                'line_items[0][price_data][unit_amount]' => $amountCents,
                'line_items[0][price_data][product_data][name]' => 'Pedido #'.($order->order_number ?? ''),
                'line_items[0][quantity]' => 1,
                'payment_intent_data[metadata][order_id]' => (string) ($order->id ?? ''),
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Stripe retornou erro: '.$response->status().' '.$response->body());
        }

        $data = $response->json();

        return [
            'status' => 'pending',
            'external_id' => (string) ($data['id'] ?? ''),
            'qr_code' => null,
            'qr_code_image' => null,
            'checkout_url' => $data['url'] ?? null,
            'expires_at' => isset($data['expires_at']) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $data['expires_at']) : now()->addHours(2),
            'raw' => $data,
        ];
    }

    private function account(string $slug): ?object
    {
        return DB::table('restaurant_payment_accounts')
            ->where('restaurant_slug', $slug)
            ->where('provider', 'stripe')
            ->where('status', 'connected')
            ->whereNotNull('access_token')
            ->first();
    }
}
