<?php

namespace App\Services\Payments;

use Illuminate\Support\Str;

/**
 * Driver mock — só em ambiente local/testing.
 * Gera um QR Code fictício que "expira" em 2h.
 * Útil para testar o front do checkout sem depender de nenhum provedor externo.
 */
class MockDriver implements PaymentDriverContract
{
    public static function providerId(): string
    {
        return 'mock';
    }

    public function create(object $order, string $paymentMethod): array
    {
        $fakePayload = '00020126'.Str::random(48).'5303986';

        return [
            'status' => 'pending',
            'external_id' => 'MOCK-'.Str::upper(Str::random(10)),
            'qr_code' => $fakePayload,
            'qr_code_image' => null,
            'checkout_url' => null,
            'expires_at' => now()->addHours(2),
            'payload' => [
                'note' => 'Intent gerada em modo mock. Não represente pagamento real.',
            ],
            'raw' => ['mocked' => true],
        ];
    }
}
