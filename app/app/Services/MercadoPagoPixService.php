<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Serviço de cobrança PIX para assinaturas da plataforma DeliveryOS.
 * Usa a API oficial do Mercado Pago (/v1/payments com payment_method_id=pix).
 *
 * O access_token utilizado é o da conta MASTER (dona do SaaS), armazenado em platform_settings.
 * Não confundir com os tokens OAuth dos restaurantes (esses vão em restaurant_payment_accounts).
 */
class MercadoPagoPixService
{
    private const BASE_URL = 'https://api.mercadopago.com';

    /**
     * Verifica se o gateway está configurado (access token presente).
     */
    public function isConfigured(): bool
    {
        return !empty(PlatformSettings::get('mp_access_token'));
    }

    /**
     * Cria uma cobrança PIX para pagar uma fatura da plataforma.
     * Retorna array com qr_code, qr_code_base64, ticket_url, payment_id, expires_at.
     *
     * @throws \RuntimeException
     */
    public function createPixCharge(object $invoice, object $restaurant): array
    {
        $token = PlatformSettings::get('mp_access_token');
        if (empty($token)) {
            throw new \RuntimeException('Mercado Pago não configurado. O super admin precisa cadastrar o Access Token em /superadmin/config/mercadopago.');
        }

        // Idempotência: 1 chave por invoice
        $idempotencyKey = 'invoice-'.$invoice->id.'-'.substr(hash('sha256', (string) $invoice->id.$invoice->created_at), 0, 16);

        // O PIX do MP expira em 24h por padrão; podemos setar até 30 dias.
        $expiresAt = now()->addHours(24);

        $payload = [
            'transaction_amount' => (float) $invoice->amount,
            'description' => 'Assinatura DeliveryOS - '.$restaurant->name.' - #'.$invoice->id,
            'payment_method_id' => 'pix',
            'external_reference' => 'invoice_'.$invoice->id,
            'notification_url' => url('/webhook/mercadopago/subscription'),
            'date_of_expiration' => $expiresAt->toIso8601String(),
            'payer' => [
                'email' => $restaurant->email ?: 'assinatura+'.$restaurant->slug.'@deliveryos.com',
                'first_name' => Str::limit($restaurant->name, 40, ''),
            ],
        ];

        $response = Http::withToken($token)
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->timeout(20)
            ->acceptJson()
            ->asJson()
            ->post(self::BASE_URL.'/v1/payments', $payload);

        if (!$response->successful()) {
            Log::error('MP PIX failed', ['status' => $response->status(), 'body' => $response->body()]);
            $msg = $response->json('message') ?? 'Erro ao criar cobrança PIX no Mercado Pago.';
            throw new \RuntimeException($msg);
        }

        $data = $response->json();
        $poi = $data['point_of_interaction']['transaction_data'] ?? [];

        return [
            'payment_id' => (string) ($data['id'] ?? ''),
            'status' => $data['status'] ?? 'pending',
            'qr_code' => $poi['qr_code'] ?? null,               // "copia e cola"
            'qr_code_base64' => $poi['qr_code_base64'] ?? null, // imagem QR base64
            'ticket_url' => $poi['ticket_url'] ?? null,         // link com QR renderizado
            'expires_at' => $expiresAt,
            'raw' => $data,
        ];
    }

    /**
     * Consulta o status atual de um pagamento no MP.
     */
    public function fetchPayment(string $paymentId): ?array
    {
        $token = PlatformSettings::get('mp_access_token');
        if (empty($token) || $paymentId === '') return null;

        $response = Http::withToken($token)
            ->timeout(15)
            ->acceptJson()
            ->get(self::BASE_URL.'/v1/payments/'.$paymentId);

        if (!$response->successful()) {
            Log::warning('MP fetchPayment failed', ['id' => $paymentId, 'status' => $response->status()]);
            return null;
        }

        return $response->json();
    }

    /**
     * Cobra uma fatura de mensalidade usando um token de cartão gerado pelo
     * Card Payment Brick no browser do restaurante. O cartão NUNCA passa pelo
     * nosso servidor — só o token opaco.
     *
     * @param  array{token:string, payment_method_id:string, installments?:int, issuer_id?:string, payer_email?:string, payer_id_type?:string, payer_id_number?:string}  $data
     * @return array{status:string, external_id:string, status_detail:string, raw:array<string,mixed>}
     */
    public function chargeCardToken(object $invoice, object $restaurant, array $data): array
    {
        $token = PlatformSettings::get('mp_access_token');
        if (empty($token)) {
            throw new \RuntimeException('Mercado Pago não configurado.');
        }

        $cardToken = trim((string) ($data['token'] ?? ''));
        if ($cardToken === '') {
            throw new \RuntimeException('Token do cartão ausente.');
        }

        $installments = (int) ($data['installments'] ?? 1);
        if ($installments < 1) $installments = 1;

        $payerEmail = trim((string) ($data['payer_email'] ?? ''));
        if ($payerEmail === '') {
            $payerEmail = $restaurant->email ?: 'assinatura+'.$restaurant->slug.'@deliveryos.com';
        }

        $payload = [
            'transaction_amount' => (float) $invoice->amount,
            'token' => $cardToken,
            'description' => 'Assinatura DeliveryOS - '.$restaurant->name.' - #'.$invoice->id,
            'installments' => $installments,
            'payment_method_id' => (string) ($data['payment_method_id'] ?? ''),
            'external_reference' => 'invoice_'.$invoice->id,
            'notification_url' => url('/webhook/mercadopago/subscription'),
            'payer' => [
                'email' => $payerEmail,
                'first_name' => Str::limit((string) $restaurant->name, 40, ''),
            ],
        ];

        if (!empty($data['issuer_id'])) {
            $payload['issuer_id'] = (string) $data['issuer_id'];
        }
        if (!empty($data['payer_id_type']) && !empty($data['payer_id_number'])) {
            $payload['payer']['identification'] = [
                'type' => (string) $data['payer_id_type'],
                'number' => (string) $data['payer_id_number'],
            ];
        }

        $idempotencyKey = 'sub-invoice-'.$invoice->id.'-'.substr(hash('sha256', $cardToken), 0, 20);

        $response = Http::withToken($token)
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->timeout(20)
            ->acceptJson()
            ->asJson()
            ->post(self::BASE_URL.'/v1/payments', $payload);

        $body = $response->json();
        if (!is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        if (!$response->successful()) {
            Log::warning('MP card charge (subscription) failed', ['invoice' => $invoice->id, 'status' => $response->status(), 'body' => $body]);
            $msg = (string) ($body['message'] ?? $body['error'] ?? 'Cartão recusado pelo Mercado Pago.');
            throw new \RuntimeException($msg);
        }

        $rawStatus = (string) ($body['status'] ?? 'pending');
        $statusMap = [
            'approved'     => 'paid',
            'in_process'   => 'pending',
            'authorized'   => 'pending',
            'pending'      => 'pending',
            'rejected'     => 'failed',
            'cancelled'    => 'cancelled',
            'refunded'     => 'refunded',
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
}
