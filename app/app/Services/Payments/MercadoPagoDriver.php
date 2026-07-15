<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Driver Mercado Pago (Preferences / Point of interaction PIX).
 *
 * Usa o token OAuth cadastrado em restaurant_payment_accounts (provider = mercadopago).
 * Se o token não existir/estiver inválido, o PaymentService NÃO chama este driver — ele
 * cai automaticamente no PixManualDriver, então esta classe pode assumir presença de token.
 */
class MercadoPagoDriver implements PaymentDriverContract
{
    private const BASE_URL = 'https://api.mercadopago.com';

    public static function providerId(): string
    {
        return 'mercadopago';
    }

    public function create(object $order, string $paymentMethod): array
    {
        $account = $this->account((string) ($order->restaurant_slug ?? ''));
        if (! $account) {
            throw new \RuntimeException('Conta Mercado Pago nao encontrada para o restaurante.');
        }

        $token = $this->decryptToken((string) ($account->access_token ?? ''));
        if ($token === '') {
            throw new \RuntimeException('Access token do Mercado Pago vazio.');
        }

        $method = mb_strtolower($paymentMethod);
        // Cartão → NÃO cria mais Preference (que redireciona). Retorna dados para o
        // Card Payment Brick renderizar o formulário embutido na loja. O charge real
        // acontece depois em chargeCardToken() quando o front envia o token do cartão.
        // PIX → cria payment direto e retorna qr_code + qr_code_base64 (já era embutido).
        if (in_array($method, ['credit', 'credit_card', 'debit', 'debit_card', 'cartao', 'card'], true)) {
            return $this->prepareCardBrick($account, $order);
        }

        return $this->createPixPayment($token, $order);
    }

    private function createPixPayment(string $token, object $order): array
    {
        $amount = round((float) ($order->total ?? 0), 2);
        $description = 'Pedido #'.($order->order_number ?? '').' - '.($order->restaurant_slug ?? '');

        $response = Http::withToken($token)
            ->timeout((int) config('deliveryos.payments.timeout', 20))
            ->acceptJson()
            ->asJson()
            ->post(self::BASE_URL.'/v1/payments', [
                'transaction_amount' => $amount,
                'description' => $description,
                'payment_method_id' => 'pix',
                'external_reference' => (string) ($order->id ?? ''),
                'payer' => [
                    'email' => (string) ($order->customer_email ?? 'cliente@deliveryos.local'),
                    'first_name' => (string) ($order->customer_name ?? 'Cliente'),
                ],
                'notification_url' => rtrim(config('app.url'), '/').'/webhooks/mercadopago',
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Mercado Pago retornou erro (PIX): '.$response->status().' '.$response->body());
        }

        $data = $response->json();
        $poi = $data['point_of_interaction']['transaction_data'] ?? [];
        $qrImage = $poi['qr_code_base64'] ?? null;

        return [
            'status' => 'pending',
            'external_id' => (string) ($data['id'] ?? ''),
            'qr_code' => $poi['qr_code'] ?? null,
            'qr_code_image' => $qrImage ? 'data:image/png;base64,'.$qrImage : null,
            'checkout_url' => $poi['ticket_url'] ?? null,
            'expires_at' => isset($data['date_of_expiration']) ? \Illuminate\Support\Carbon::parse($data['date_of_expiration']) : now()->addHours(2),
            'raw' => $data,
        ];
    }

    /**
     * Prepara os dados para o Card Payment Brick renderizar o formulário
     * EMBUTIDO no domínio da loja. Nenhuma URL de checkout externo é gerada.
     * O charge só acontece em chargeCardToken() depois que o Brick tokeniza o cartão.
     */
    private function prepareCardBrick(object $account, object $order): array
    {
        $amount = round((float) ($order->total ?? 0), 2);
        $publicKey = $this->publicKeyFromAccount($account);

        if ($publicKey === '') {
            throw new \RuntimeException('Public key do Mercado Pago nao configurada para este restaurante. Reconecte a conta.');
        }

        return [
            'status' => 'pending',
            'external_id' => null,          // só teremos payment_id após o charge
            'qr_code' => null,
            'qr_code_image' => null,
            'checkout_url' => null,         // ← NUNCA redireciona
            'brick' => [
                'provider' => 'mercadopago',
                'public_key' => $publicKey,
                'amount' => $amount,
                'order_id' => (string) ($order->id ?? ''),
                'order_number' => (string) ($order->order_number ?? ''),
                'restaurant_slug' => (string) ($order->restaurant_slug ?? ''),
            ],
            'expires_at' => now()->addMinutes(30),
            'raw' => null,
        ];
    }

    /**
     * Executa o charge real usando o token do cartão gerado pelo Brick no browser.
     * Chamado pelo StorefrontController quando o cliente termina de preencher o form.
     *
     * @param  array{token: string, payment_method_id?: string, installments?: int, issuer_id?: string, payer_email?: string, payer_identification?: array{type?: string, number?: string}}  $data
     * @return array{status: string, external_id: string, status_detail: string, raw: array<string,mixed>}
     */
    public function chargeCardToken(object $order, array $data): array
    {
        $account = $this->account((string) ($order->restaurant_slug ?? ''));
        if (! $account) {
            throw new \RuntimeException('Conta Mercado Pago nao encontrada para o restaurante.');
        }
        $token = $this->decryptToken((string) ($account->access_token ?? ''));
        if ($token === '') {
            throw new \RuntimeException('Access token do Mercado Pago vazio.');
        }

        $cardToken = trim((string) ($data['token'] ?? ''));
        if ($cardToken === '') {
            throw new \RuntimeException('Token do cartão ausente.');
        }

        $amount = round((float) ($order->total ?? 0), 2);
        $installments = (int) ($data['installments'] ?? 1);
        if ($installments < 1) $installments = 1;

        $payerEmail = trim((string) ($data['payer_email'] ?? ($order->customer_email ?? '')));
        if ($payerEmail === '') {
            $payerEmail = 'cliente+'.($order->id ?? 'x').'@deliveryos.local';
        }

        $payload = [
            'transaction_amount' => $amount,
            'token' => $cardToken,
            'description' => 'Pedido #'.($order->order_number ?? '').' - '.($order->restaurant_slug ?? ''),
            'installments' => $installments,
            'payment_method_id' => (string) ($data['payment_method_id'] ?? ''),
            'external_reference' => (string) ($order->id ?? ''),
            'notification_url' => rtrim(config('app.url'), '/').'/webhooks/mercadopago',
            'payer' => [
                'email' => $payerEmail,
            ],
        ];

        if (! empty($data['issuer_id'])) {
            $payload['issuer_id'] = (string) $data['issuer_id'];
        }
        if (! empty($data['payer_identification']['type']) && ! empty($data['payer_identification']['number'])) {
            $payload['payer']['identification'] = [
                'type' => (string) $data['payer_identification']['type'],
                'number' => (string) $data['payer_identification']['number'],
            ];
        }

        $idempotencyKey = 'order-'.($order->id ?? '').'-'.substr(hash('sha256', $cardToken), 0, 20);

        $response = Http::withToken($token)
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->timeout((int) config('deliveryos.payments.timeout', 20))
            ->acceptJson()
            ->asJson()
            ->post(self::BASE_URL.'/v1/payments', $payload);

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        if (! $response->successful()) {
            $msg = (string) ($body['message'] ?? $body['error'] ?? 'Erro ao processar cartão.');
            throw new \RuntimeException('Mercado Pago rejeitou o cartão: '.$msg);
        }

        $rawStatus = (string) ($body['status'] ?? 'pending');
        $statusMap = [
            'approved'   => 'paid',
            'in_process' => 'pending',
            'authorized' => 'pending',
            'pending'    => 'pending',
            'rejected'   => 'failed',
            'cancelled'  => 'cancelled',
            'refunded'   => 'refunded',
            'charged_back' => 'refunded',
        ];
        $status = $statusMap[$rawStatus] ?? 'pending';

        return [
            'status' => $status,
            'external_id' => (string) ($body['id'] ?? ''),
            'status_detail' => (string) ($body['status_detail'] ?? ''),
            'raw' => $body,
        ];
    }

    private function publicKeyFromAccount(object $account): string
    {
        $metadata = $account->metadata ?? null;
        if (is_string($metadata) && $metadata !== '') {
            $decoded = json_decode($metadata, true);
            if (is_array($decoded)) {
                return trim((string) ($decoded['public_key'] ?? ''));
            }
        }
        if (is_array($metadata)) {
            return trim((string) ($metadata['public_key'] ?? ''));
        }
        return '';
    }

    private function account(string $slug): ?object
    {
        return DB::table('restaurant_payment_accounts')
            ->where('restaurant_slug', $slug)
            ->where('provider', 'mercadopago')
            ->where('status', 'connected')
            ->whereNotNull('access_token')
            ->first();
    }

    private function decryptToken(string $encrypted): string
    {
        if ($encrypted === '') {
            return '';
        }
        try {
            return (string) Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            // Token pode estar em texto plano se foi persistido antes da criptografia.
            return $encrypted;
        }
    }
}
