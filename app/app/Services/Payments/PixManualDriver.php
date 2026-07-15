<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\DB;

/**
 * Driver "PIX manual": não conversa com nenhuma API externa.
 * Gera uma intent com a chave PIX cadastrada em restaurant_settings.fiscal.pix_key
 * (ou fallback textual) para o cliente pagar copiando/colando.
 *
 * Usado como fallback quando o restaurante ainda não tem OAuth Mercado Pago/Stripe.
 */
class PixManualDriver implements PaymentDriverContract
{
    public static function providerId(): string
    {
        return 'pix_manual';
    }

    public function create(object $order, string $paymentMethod): array
    {
        $slug = (string) ($order->restaurant_slug ?? '');
        $pixKey = $this->fetchPixKey($slug);
        $amount = number_format((float) ($order->total ?? 0), 2, '.', '');

        $textInstructions = $pixKey !== null
            ? "Pague por PIX manual. Chave: {$pixKey}. Valor: R$ {$amount}. Envie o comprovante no WhatsApp."
            : "O restaurante ainda nao configurou a chave PIX. Entre em contato pelo WhatsApp para concluir o pagamento.";

        return [
            'status' => 'pending',
            'external_id' => null,
            'qr_code' => null,
            'qr_code_image' => null,
            'checkout_url' => null,
            'payload' => [
                'instructions' => $textInstructions,
                'pix_key' => $pixKey,
                'amount' => $amount,
            ],
            'raw' => null,
        ];
    }

    private function fetchPixKey(string $slug): ?string
    {
        if (! $slug) {
            return null;
        }

        // Descobre quais colunas existem em restaurant_settings (fiscal foi adicionada em outra migration
        // mas pode não existir em todos os ambientes).
        $columns = ['payments'];
        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('restaurant_settings', 'fiscal')) {
                $columns[] = 'fiscal';
            }
        } catch (\Throwable $_e) {
            // fallback conservador
        }

        $row = DB::table('restaurant_settings')
            ->where('restaurant_slug', $slug)
            ->first($columns);
        if (! $row) {
            return null;
        }

        foreach ($columns as $col) {
            $decoded = is_string($row->{$col} ?? null) ? json_decode((string) $row->{$col}, true) : ($row->{$col} ?? null);
            if (is_array($decoded)) {
                $key = $decoded['pix_key'] ?? $decoded['pix'] ?? null;
                if (is_string($key) && trim($key) !== '') {
                    return trim($key);
                }
            }
        }

        return null;
    }
}
